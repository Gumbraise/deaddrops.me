<?php

namespace App\Tests\Unit;

use App\Push\FcmClient;
use App\Push\UnregisteredTokenException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class FcmClientTest extends TestCase
{
    public function testItSignsInWithTheServiceAccountThenSendsWithTheHttpV1Api(): void
    {
        $requests = [];
        $http = new MockHttpClient(function (string $method, string $url, array $options) use (&$requests): MockResponse {
            $requests[] = [$method, $url, $options];

            return str_contains($url, 'oauth2')
                ? new MockResponse(json_encode(['access_token' => 'ya29.test', 'expires_in' => 3599]))
                : new MockResponse('{"name":"projects/p/messages/1"}');
        });
        $fcm = new FcmClient($http, new ArrayAdapter(), $this->credentials());

        $fcm->send('device-token', 'Hello', 'World', ['url' => 'deaddrops://chat/1']);
        $fcm->send('device-token', 'Again', 'Body');

        // One access token for both messages
        self::assertCount(3, $requests);
        [$method, $url, $options] = $requests[0];
        self::assertSame('https://oauth2.googleapis.com/token', $url);
        parse_str($options['body'], $form);
        self::assertSame('urn:ietf:params:oauth:grant-type:jwt-bearer', $form['grant_type']);
        $claims = json_decode(base64_decode(strtr(explode('.', $form['assertion'])[1], '-_', '+/')), true);
        self::assertSame('push@test.iam.gserviceaccount.com', $claims['iss']);
        self::assertSame('https://www.googleapis.com/auth/firebase.messaging', $claims['scope']);

        [$method, $url, $options] = $requests[1];
        self::assertSame('https://fcm.googleapis.com/v1/projects/deaddrops-test/messages:send', $url);
        self::assertContains('Authorization: Bearer ya29.test', $options['headers']);
        $message = json_decode($options['body'], true)['message'];
        self::assertSame('device-token', $message['token']);
        self::assertSame(['title' => 'Hello', 'body' => 'World'], $message['notification']);
        self::assertSame(['url' => 'deaddrops://chat/1'], $message['data']);
        // Without data: an empty JSON object, FCM refuses a list
        self::assertStringContainsString('"data":{}', $requests[2][2]['body']);
    }

    public function testAnUnregisteredPhoneIsReported(): void
    {
        $http = new MockHttpClient([
            new MockResponse(json_encode(['access_token' => 'ya29.test', 'expires_in' => 3599])),
            new MockResponse(json_encode(['error' => ['status' => 'NOT_FOUND', 'details' => [['errorCode' => 'UNREGISTERED']]]]), ['http_code' => 404]),
        ]);

        $this->expectException(UnregisteredTokenException::class);
        (new FcmClient($http, new ArrayAdapter(), $this->credentials()))->send('old-token', 'Hi', 'There');
    }

    public function testWithoutCredentialsNothingIsConfigured(): void
    {
        self::assertFalse((new FcmClient(new MockHttpClient(), new ArrayAdapter(), ''))->isConfigured());
    }

    private function credentials(): string
    {
        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => \OPENSSL_KEYTYPE_RSA]);
        openssl_pkey_export($key, $pem);

        return json_encode(['project_id' => 'deaddrops-test', 'client_email' => 'push@test.iam.gserviceaccount.com', 'private_key' => $pem]);
    }
}
