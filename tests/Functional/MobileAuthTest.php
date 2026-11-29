<?php

namespace App\Tests\Functional;

use App\Entity\User;
use App\Repository\UserRepository;
use Jose\Component\Core\AlgorithmManager;
use Jose\Component\Core\JWK;
use Jose\Component\Core\JWKSet;
use Jose\Component\KeyManagement\JWKFactory;
use Jose\Component\Signature\Algorithm\RS256;
use Jose\Component\Signature\JWSBuilder;
use Jose\Component\Signature\Serializer\CompactSerializer;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class MobileAuthTest extends WebTestCase
{
    use FixturesTrait;
    use JsonApiTrait;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();
    }

    public function testSignUpGivesATokenThatOpensTheApi(): void
    {
        $data = $this->api('POST', '/api/auth/register', [
            'email' => 'Bob@Example.test',
            'username' => 'bob',
            'password' => self::PASSWORD,
            'acceptTerms' => true,
            'marketingOptIn' => true,
            'device' => 'iPhone',
        ]);

        self::assertResponseStatusCodeSame(201);
        self::assertTrue($data['created']);
        self::assertStringStartsWith('ddm_', $data['token']);
        self::assertSame('bob', $data['user']['username']);
        self::assertTrue($data['user']['marketingOptIn']);
        self::assertQueuedEmailCount(1); // welcome

        $me = $this->api('GET', '/api/me', token: $data['token']);
        self::assertResponseIsSuccessful();
        self::assertSame('bob@example.test', $me['email']);

        // No session: the token is needed on every call
        $this->api('GET', '/api/me', token: null);
        self::assertResponseStatusCodeSame(401);
    }

    public function testSignUpIsValidated(): void
    {
        $this->createUser('alice');

        $data = $this->api('POST', '/api/auth/register', ['email' => 'nope', 'username' => 'a', 'password' => 'short', 'acceptTerms' => false]);
        self::assertResponseStatusCodeSame(422);
        $paths = array_unique(array_column($data['violations'], 'propertyPath'));
        sort($paths);
        self::assertSame(['acceptTerms', 'email', 'password', 'username'], $paths);

        $data = $this->api('POST', '/api/auth/register', ['email' => 'other@example.test', 'username' => 'alice', 'password' => self::PASSWORD, 'acceptTerms' => true]);
        self::assertResponseStatusCodeSame(422);
        self::assertSame(['username'], array_column($data['violations'], 'propertyPath'));
    }

    public function testLoginWithAUsernameNotifiesTheUser(): void
    {
        $this->createUser('alice');

        $this->api('POST', '/api/auth/login', ['username' => 'alice', 'password' => 'wrong password!']);
        self::assertResponseStatusCodeSame(401);

        $token = $this->loginWithToken('ALICE');
        self::assertQueuedEmailCount(1);
        self::assertEmailSubjectContains(self::getMailerMessage(0), 'New login');

        $this->api('POST', '/api/auth/logout', token: $token);
        self::assertResponseStatusCodeSame(204);
        $this->api('GET', '/api/me', token: $token);
        self::assertResponseStatusCodeSame(401);
    }

    public function testForgottenUsernameAndPasswordAreEmailedWithoutRevealingAccounts(): void
    {
        $this->createUser('alice', 'alice@example.test');

        $this->api('POST', '/api/auth/forgot-username', ['email' => 'alice@example.test']);
        self::assertResponseStatusCodeSame(202);
        self::assertEmailHtmlBodyContains(self::getMailerMessage(0), 'alice');

        $this->api('POST', '/api/auth/forgot-password', ['email' => 'alice@example.test']);
        self::assertResponseStatusCodeSame(202);
        self::assertEmailHtmlBodyContains(self::getMailerMessage(1), '/reset-password/reset/');

        $this->api('POST', '/api/auth/forgot-password', ['email' => 'nobody@example.test']);
        self::assertResponseStatusCodeSame(202);
        self::assertQueuedEmailCount(2);
    }

    public function testGoogleSignInCreatesThenFindsTheAccount(): void
    {
        $key = $this->mockProviderKeys();

        $data = $this->api('POST', '/api/auth/social', ['provider' => 'google', 'token' => $this->idToken($key, ['sub' => 'g-1', 'email' => 'Carol.Smith@gmail.test', 'email_verified' => true, 'name' => 'Carol Smith'])]);
        self::assertResponseIsSuccessful();
        self::assertTrue($data['created']);
        self::assertSame('carol_smith', $data['user']['username']);

        $data = $this->api('POST', '/api/auth/social', ['provider' => 'google', 'token' => $this->idToken($key, ['sub' => 'g-1'])]);
        self::assertResponseIsSuccessful();
        self::assertFalse($data['created']);
        self::assertSame('carol_smith', $data['user']['username']);
    }

    public function testGoogleSignInLinksAnAccountWithTheSameVerifiedEmail(): void
    {
        $key = $this->mockProviderKeys();
        $alice = $this->createUser('alice', 'alice@example.test');

        $data = $this->api('POST', '/api/auth/social', ['provider' => 'google', 'token' => $this->idToken($key, ['sub' => 'g-2', 'email' => 'alice@example.test', 'email_verified' => true])]);
        self::assertResponseIsSuccessful();
        self::assertFalse($data['created']);
        self::assertSame('alice', $data['user']['username']);

        $this->em()->clear();
        self::assertSame('g-2', $this->em()->find(User::class, $alice->getId())?->getSocialId(\App\Auth\Social\SocialProvider::Google));
    }

    public function testForgedOrForeignTokensAreRefused(): void
    {
        $key = $this->mockProviderKeys();

        $this->api('POST', '/api/auth/social', ['provider' => 'google', 'token' => $this->idToken($key, ['sub' => 'g-3', 'aud' => 'another-app'])]);
        self::assertResponseStatusCodeSame(401);

        $this->api('POST', '/api/auth/social', ['provider' => 'google', 'token' => $this->idToken(JWKFactory::createRSAKey(2048, ['alg' => 'RS256', 'kid' => 'test']), ['sub' => 'g-3'])]);
        self::assertResponseStatusCodeSame(401);

        $this->api('POST', '/api/auth/social', ['provider' => 'google', 'token' => $this->idToken($key, ['sub' => 'g-3', 'exp' => time() - 3600])]);
        self::assertResponseStatusCodeSame(401);

        self::assertNull(static::getContainer()->get(UserRepository::class)->findOneBySocialId(\App\Auth\Social\SocialProvider::Google, 'g-3'));
    }

    public function testAppleSignInKeepsTheNameTheAppGot(): void
    {
        $key = $this->mockProviderKeys();

        $data = $this->api('POST', '/api/auth/social', ['provider' => 'apple', 'name' => 'Ada Lovelace', 'token' => $this->idToken($key, [
            'iss' => 'https://appleid.apple.com', 'aud' => 'com.zenoova.deaddrops', 'sub' => 'a-1', 'email' => 'ada@privaterelay.appleid.test', 'email_verified' => 'true',
        ])]);
        self::assertResponseIsSuccessful();
        self::assertTrue($data['created']);
        self::assertSame('ada_lovelace', $data['user']['username']);
    }

    public function testATokenOfAnotherProviderIsRefused(): void
    {
        $key = $this->mockProviderKeys();

        // a valid Google token, sent as an Apple one
        $data = $this->api('POST', '/api/auth/social', ['provider' => 'apple', 'token' => $this->idToken($key, ['sub' => 'g-4', 'email' => 'dan@gmail.test', 'email_verified' => true])]);
        self::assertResponseStatusCodeSame(401);

        // an Apple-signed token whose issuer is not Apple
        $this->api('POST', '/api/auth/social', ['provider' => 'google', 'token' => $this->idToken($key, ['iss' => 'https://evil.test', 'sub' => 'g-4'])]);
        self::assertResponseStatusCodeSame(401);
        self::assertNotEmpty($data['detail'] ?? null);

        self::assertNull(static::getContainer()->get(UserRepository::class)->findOneBySocialId(\App\Auth\Social\SocialProvider::Google, 'g-4'));
    }

    public function testFacebookSignInWithAGraphTokenOrALimitedLoginToken(): void
    {
        $key = $this->mockProviderKeys(graph: ['id' => '123456'], me: ['id' => 'f-1', 'name' => 'Erin Doe', 'email' => 'erin@example.test']);

        $data = $this->api('POST', '/api/auth/social', ['provider' => 'facebook', 'token' => 'EAAGraphAccessToken']);
        self::assertResponseIsSuccessful();
        self::assertTrue($data['created']);
        self::assertSame('erin_doe', $data['user']['username']);

        // iOS "Limited Login": an ID token, verified by the firewall
        $data = $this->api('POST', '/api/auth/social', ['provider' => 'facebook', 'token' => $this->idToken($key, ['iss' => 'https://www.facebook.com', 'aud' => '123456', 'sub' => 'f-1'])]);
        self::assertResponseIsSuccessful();
        self::assertFalse($data['created']);
        self::assertSame('erin_doe', $data['user']['username']);
    }

    public function testAGraphTokenOfAnotherFacebookAppIsRefused(): void
    {
        $this->mockProviderKeys(graph: ['id' => '999'], me: ['id' => 'f-2', 'email' => 'frank@example.test']);

        $this->api('POST', '/api/auth/social', ['provider' => 'facebook', 'token' => 'EAAOtherApp']);
        self::assertResponseStatusCodeSame(401);
    }

    /**
     * Serves the discovery documents and the signing keys of the providers, and the Facebook Graph API.
     *
     * @param array<string, mixed> $graph the answer of graph.facebook.com/app
     * @param array<string, mixed> $me    the answer of graph.facebook.com/me
     */
    private function mockProviderKeys(array $graph = [], array $me = []): JWK
    {
        $key = JWKFactory::createRSAKey(2048, ['alg' => 'RS256', 'use' => 'sig', 'kid' => 'test']);
        $jwks = json_encode(new JWKSet([$key->toPublic()]), \JSON_THROW_ON_ERROR);

        static::getContainer()->set('http_client', new MockHttpClient(static function (string $method, string $url) use ($jwks, $graph, $me): MockResponse {
            $origin = (string) preg_replace('#^(https://[^/]+).*$#', '$1', $url);

            return match (true) {
                str_ends_with($url, '/.well-known/openid-configuration') => new MockResponse(json_encode(['issuer' => $origin, 'jwks_uri' => $origin.'/keys'], \JSON_THROW_ON_ERROR)),
                str_ends_with($url, '/keys') => new MockResponse($jwks),
                str_starts_with($url, 'https://graph.facebook.com/v21.0/app') => new MockResponse(json_encode($graph, \JSON_THROW_ON_ERROR)),
                str_starts_with($url, 'https://graph.facebook.com/v21.0/me') => new MockResponse(json_encode($me, \JSON_THROW_ON_ERROR)),
                default => new MockResponse('', ['http_code' => 404]),
            };
        }));

        return $key;
    }

    /**
     * A Google ID token by default.
     *
     * @param array<string, mixed> $claims
     */
    private function idToken(JWK $key, array $claims): string
    {
        $claims += ['iss' => 'https://accounts.google.com', 'aud' => 'test-google-client.apps.googleusercontent.com', 'iat' => time(), 'exp' => time() + 600];
        $jws = (new JWSBuilder(new AlgorithmManager([new RS256()])))
            ->create()
            ->withPayload(json_encode($claims, \JSON_THROW_ON_ERROR))
            ->addSignature($key, ['alg' => 'RS256', 'kid' => 'test'])
            ->build();

        return (new CompactSerializer())->serialize($jws, 0);
    }

    public function testTheAppleWebFlowHandsTheTokenToTheApp(): void
    {
        $this->client->request('POST', '/auth/apple/callback', ['id_token' => 'a.b.c', 'state' => 'xyz', 'user' => '{"name":{"firstName":"Ada","lastName":"Lovelace"}}']);

        self::assertResponseRedirects('deaddrops://auth/apple#id_token=a.b.c&state=xyz&name=Ada+Lovelace', 303);
    }
}
