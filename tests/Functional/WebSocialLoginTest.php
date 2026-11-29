<?php

namespace App\Tests\Functional;

use App\Auth\Social\SocialProvider;
use App\Repository\UserRepository;
use App\Security\WebLogin\AppleClientSecret;
use App\Security\WebLogin\WebLoginProviders;
use Jose\Component\Core\AlgorithmManager;
use Jose\Component\Core\JWK;
use Jose\Component\Core\JWKSet;
use Jose\Component\KeyManagement\JWKFactory;
use Jose\Component\Signature\Algorithm\ES256;
use Jose\Component\Signature\Algorithm\RS256;
use Jose\Component\Signature\JWSBuilder;
use Jose\Component\Signature\JWSVerifier;
use Jose\Component\Signature\Serializer\CompactSerializer;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class WebSocialLoginTest extends WebTestCase
{
    use FixturesTrait;

    private const string GOOGLE_CLIENT_ID = 'test-google-web.apps.googleusercontent.com';

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();
    }

    public function testTheModalOffersTheProvidersThenEmail(): void
    {
        $crawler = $this->client->request('GET', '/login');
        self::assertResponseIsSuccessful();

        $buttons = $crawler->filter('form[method=get] button')->each(static fn ($button): string => trim(preg_replace('/\s+/', ' ', $button->text())));
        self::assertSame(['Continue with Apple', 'Continue with Facebook', 'Continue with Google'], $buttons);
        self::assertSelectorTextContains('[data-reveal-target=button]', 'Log in with email');
        // the email form waits behind its button
        self::assertCount(1, $crawler->filter('[data-reveal-target=content][hidden] input[name=email]'));

        $crawler = $this->client->request('GET', '/register');
        self::assertSelectorTextContains('[data-reveal-target=button]', 'Sign up with email');
        self::assertSelectorTextContains('[data-controller=reveal]', 'By continuing, you agree to the Terms');
        self::assertCount(1, $crawler->filter('[data-reveal-target=content][hidden]'));
    }

    public function testAFailedEmailLoginShowsTheFormRightAway(): void
    {
        $this->createUser('alice', 'alice@example.test');
        $crawler = $this->client->request('GET', '/login');
        $this->client->submit($crawler->filter('form[method=post]')->form(['email' => 'alice@example.test', 'password' => 'wrong']));
        $crawler = $this->client->followRedirect();

        self::assertSelectorExists('[role=alert], .text-destructive');
        self::assertCount(0, $crawler->filter('[data-reveal-target=content][hidden]'));
    }

    public function testGoogleSignInCreatesTheAccountAndComesBackToThePage(): void
    {
        $key = JWKFactory::createRSAKey(2048, ['alg' => 'RS256', 'use' => 'sig', 'kid' => 'test']);
        $nonce = null;
        $tokenRequest = null;
        static::getContainer()->set('http_client', new MockHttpClient(function (string $method, string $url, array $options) use ($key, &$nonce, &$tokenRequest): MockResponse {
            return match (true) {
                str_ends_with($url, '/.well-known/openid-configuration') => new MockResponse(json_encode([
                    'issuer' => 'https://accounts.google.com',
                    'authorization_endpoint' => 'https://accounts.google.com/o/oauth2/v2/auth',
                    'token_endpoint' => 'https://oauth2.googleapis.com/token',
                    'jwks_uri' => 'https://www.googleapis.com/oauth2/v3/certs',
                    'response_types_supported' => ['code'],
                    'id_token_signing_alg_values_supported' => ['RS256'],
                    'token_endpoint_auth_methods_supported' => ['client_secret_basic', 'client_secret_post'],
                    'code_challenge_methods_supported' => ['S256'],
                ], \JSON_THROW_ON_ERROR)),
                str_ends_with($url, '/oauth2/v3/certs') => new MockResponse(json_encode(new JWKSet([$key->toPublic()]), \JSON_THROW_ON_ERROR)),
                'https://oauth2.googleapis.com/token' === $url => (function () use ($key, &$nonce, &$tokenRequest, $options): MockResponse {
                    $tokenRequest = $options;

                    return new MockResponse(json_encode([
                        'access_token' => 'at',
                        'token_type' => 'Bearer',
                        'expires_in' => 3600,
                        'id_token' => $this->idToken($key, [
                            'iss' => 'https://accounts.google.com', 'aud' => self::GOOGLE_CLIENT_ID, 'sub' => 'gw-1', 'nonce' => $nonce,
                            'email' => 'grace@gmail.test', 'email_verified' => true, 'name' => 'Grace Hopper',
                        ]),
                    ], \JSON_THROW_ON_ERROR));
                })(),
                default => new MockResponse('', ['http_code' => 404]),
            };
        }));

        $this->client->request('GET', '/login/google', ['_target_path' => '/countries']);
        self::assertResponseRedirects();
        $location = (string) $this->client->getResponse()->headers->get('Location');
        self::assertStringStartsWith('https://accounts.google.com/o/oauth2/v2/auth?', $location);
        parse_str((string) parse_url($location, \PHP_URL_QUERY), $authorization);
        self::assertSame(self::GOOGLE_CLIENT_ID, $authorization['client_id']);
        self::assertSame('S256', $authorization['code_challenge_method']);
        $nonce = $authorization['nonce'];

        $this->client->request('GET', '/login/google/callback', ['code' => 'the-code', 'state' => $authorization['state']]);
        self::assertResponseRedirects('/countries');
        self::assertStringContainsString('code_verifier=', (string) $tokenRequest['body']);

        $user = static::getContainer()->get(UserRepository::class)->findOneBySocialId(SocialProvider::Google, 'gw-1');
        self::assertNotNull($user);
        self::assertSame('grace_hopper', $user->getUsername());

        // the session of the website now holds the account
        $this->client->request('GET', '/login');
        self::assertResponseRedirects('/');
    }

    public function testAForgedGoogleCallbackIsRefused(): void
    {
        $this->client->request('GET', '/login/google/callback', ['code' => 'the-code', 'state' => 'never-issued']);

        self::assertResponseRedirects('/login');
        self::assertNull(static::getContainer()->get(UserRepository::class)->findOneBySocialId(SocialProvider::Google, 'gw-1'));
    }

    public function testApplePostsItsAnswerWhichIsSentBackAsAGet(): void
    {
        $this->client->request('POST', '/login/apple/callback', ['code' => 'c', 'state' => 's', 'id_token' => 'a.b.c', 'user' => '{"name":{"firstName":"Ada","lastName":"Lovelace"}}']);

        self::assertResponseRedirects('http://localhost/login/apple/callback?code=c&state=s&user=%7B%22name%22%3A%7B%22firstName%22%3A%22Ada%22%2C%22lastName%22%3A%22Lovelace%22%7D%7D', 303);
    }

    public function testTheAppleClientSecretIsSignedWithTheKeyOfTheTeam(): void
    {
        $options = static::getContainer()->get(AppleClientSecret::class)->authenticate('me.deaddrops.web', 'https://appleid.apple.com/auth/token', ['body' => ['code' => 'c']]);

        self::assertSame('c', $options['body']['code']);
        self::assertSame('me.deaddrops.web', $options['body']['client_id']);
        $jws = (new CompactSerializer())->unserialize($options['body']['client_secret']);
        self::assertSame(['alg' => 'ES256', 'kid' => 'KEYID12345'], $jws->getSignature(0)->getProtectedHeader());
        $claims = json_decode((string) $jws->getPayload(), true, flags: \JSON_THROW_ON_ERROR);
        self::assertSame(['TEAMID1234', 'me.deaddrops.web', 'https://appleid.apple.com'], [$claims['iss'], $claims['sub'], $claims['aud']]);
        self::assertLessThanOrEqual(300, $claims['exp'] - $claims['iat']);

        $publicKey = JWKFactory::createFromKey(str_replace('\n', "\n", (string) $_SERVER['APPLE_PRIVATE_KEY']))->toPublic();
        self::assertTrue((new JWSVerifier(new AlgorithmManager([new ES256()])))->verifyWithKey($jws, $publicKey, 0));
    }

    public function testFacebookSignInChecksTheStateAndTheApp(): void
    {
        $exchange = null;
        static::getContainer()->set('http_client', new MockHttpClient(static function (string $method, string $url) use (&$exchange): MockResponse {
            return match (true) {
                str_starts_with($url, 'https://graph.facebook.com/v21.0/oauth/access_token') => (static function () use ($url, &$exchange): MockResponse {
                    $exchange = $url;

                    return new MockResponse('{"access_token":"EAAuser","token_type":"bearer"}');
                })(),
                str_starts_with($url, 'https://graph.facebook.com/v21.0/app') => new MockResponse('{"id":"123456"}'),
                str_starts_with($url, 'https://graph.facebook.com/v21.0/me') => new MockResponse('{"id":"fw-1","name":"Hedy Lamarr","email":"hedy@example.test"}'),
                default => new MockResponse('', ['http_code' => 404]),
            };
        }));

        // a callback that this browser did not start
        $this->client->request('GET', '/login/facebook/callback', ['code' => 'c', 'state' => 'forged']);
        self::assertResponseRedirects('/login');
        self::assertNull($exchange);

        $this->client->request('GET', '/login/facebook', ['_target_path' => '/guide']);
        parse_str((string) parse_url((string) $this->client->getResponse()->headers->get('Location'), \PHP_URL_QUERY), $authorization);
        self::assertSame('123456', $authorization['client_id']);

        $this->client->request('GET', '/login/facebook/callback', ['code' => 'the-code', 'state' => $authorization['state']]);
        self::assertResponseRedirects('/guide');
        self::assertStringContainsString('client_secret=test-facebook-secret', (string) $exchange);
        self::assertSame('hedy_lamarr', static::getContainer()->get(UserRepository::class)->findOneBySocialId(SocialProvider::Facebook, 'fw-1')?->getUsername());

        // the state is used once
        $this->client->request('GET', '/logout');
        $this->client->request('GET', '/login/facebook/callback', ['code' => 'the-code', 'state' => $authorization['state']]);
        self::assertResponseRedirects('/login');
    }

    public function testAProviderWithoutSettingsIsNotOffered(): void
    {
        $providers = new WebLoginProviders('google-id', 'google-secret', '', '', '', '', '123', '');

        self::assertSame([SocialProvider::Google], $providers->enabled());
    }

    /**
     * @param array<string, mixed> $claims
     */
    private function idToken(JWK $key, array $claims): string
    {
        $claims += ['iat' => time(), 'exp' => time() + 600];
        $jws = (new JWSBuilder(new AlgorithmManager([new RS256()])))
            ->create()
            ->withPayload(json_encode($claims, \JSON_THROW_ON_ERROR))
            ->addSignature($key, ['alg' => 'RS256', 'kid' => 'test'])
            ->build();

        return (new CompactSerializer())->serialize($jws, 0);
    }
}
