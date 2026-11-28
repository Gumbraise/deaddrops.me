<?php

namespace App\Tests\Unit;

use App\Push\SendPushNotification;
use App\Push\SendPushNotificationHandler;
use App\Repository\PushDeviceRepository;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\Notifier\Bridge\Firebase\FirebaseTransport;
use Symfony\Component\Notifier\Exception\TransportException;
use Symfony\Component\Notifier\Transport\Transports;

final class SendPushNotificationHandlerTest extends TestCase
{
    public function testItSendsTheNotificationToThePhoneWithFcmV1(): void
    {
        $requests = [];
        $http = new MockHttpClient(function (string $method, string $url, array $options) use (&$requests): MockResponse {
            $requests[] = [$url, $options];

            return new MockResponse('{"name":"projects/deaddrops-test/messages/1"}', ['response_headers' => ['content-type' => 'application/json']]);
        });
        $repository = $this->createMock(PushDeviceRepository::class);
        $repository->expects(self::never())->method('deleteToken');

        $this->handler($http, $repository)(new SendPushNotification('device-token', '@alice', 'Hello', ['url' => 'deaddrops://chat/1']));

        self::assertCount(1, $requests);
        [$url, $options] = $requests[0];
        self::assertSame('https://fcm.googleapis.com/v1/projects/deaddrops-test/messages:send', $url);
        $jwt = substr((string) current(array_filter($options['headers'], static fn (string $header): bool => str_starts_with($header, 'Authorization: Bearer '))), 22);
        $claims = json_decode(base64_decode(strtr(explode('.', $jwt)[1], '-_', '+/')), true);
        self::assertSame('push@deaddrops-test.iam.gserviceaccount.com', $claims['iss']);
        $message = json_decode($options['body'], true)['message'];
        self::assertSame('device-token', $message['token']);
        self::assertSame(['title' => '@alice', 'body' => 'Hello'], $message['notification']);
        self::assertSame(['url' => 'deaddrops://chat/1'], $message['data']);
        self::assertSame('default', $message['apns']['payload']['aps']['sound']);
    }

    public function testAPhoneFcmNoLongerKnowsIsForgotten(): void
    {
        $http = new MockHttpClient(new MockResponse(
            json_encode(['error' => ['code' => 404, 'message' => 'Requested entity was not found.', 'status' => 'NOT_FOUND', 'details' => [['errorCode' => 'UNREGISTERED']]]]),
            ['http_code' => 404, 'response_headers' => ['content-type' => 'application/json']],
        ));
        $repository = $this->createMock(PushDeviceRepository::class);
        $repository->expects(self::once())->method('deleteToken')->with('old-token');

        $this->handler($http, $repository)(new SendPushNotification('old-token', 'Hi', 'There', ['url' => 'deaddrops://']));
    }

    public function testOtherFailuresAreRetried(): void
    {
        $http = new MockHttpClient(new MockResponse(
            json_encode(['error' => ['code' => 503, 'message' => 'The service is currently unavailable.', 'status' => 'UNAVAILABLE']]),
            ['http_code' => 503, 'response_headers' => ['content-type' => 'application/json']],
        ));
        $repository = $this->createMock(PushDeviceRepository::class);
        $repository->expects(self::never())->method('deleteToken');

        // Messenger retries the message
        $this->expectException(TransportException::class);
        $this->handler($http, $repository)(new SendPushNotification('device-token', 'Hi', 'There', ['url' => 'deaddrops://']));
    }

    private function handler(MockHttpClient $http, PushDeviceRepository $repository): SendPushNotificationHandler
    {
        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => \OPENSSL_KEYTYPE_RSA]);
        openssl_pkey_export($key, $pem);
        $transport = new FirebaseTransport('', 'deaddrops-test', 'push@deaddrops-test.iam.gserviceaccount.com', 'key-id', $pem, $http);

        return new SendPushNotificationHandler(new Transports(['firebase' => $transport]), $repository);
    }
}
