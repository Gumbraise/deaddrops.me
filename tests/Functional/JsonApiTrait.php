<?php

namespace App\Tests\Functional;

use Symfony\Bundle\FrameworkBundle\KernelBrowser;

/**
 * JSON calls as the mobile app makes them, with an optional Bearer token.
 */
trait JsonApiTrait
{
    private KernelBrowser $client;
    private ?string $token = null;

    /**
     * @param array<string, mixed>|null $payload
     *
     * @return array<mixed>
     */
    private function api(string $method, string $uri, ?array $payload = null, ?string $token = null): array
    {
        $token ??= $this->token;
        $server = ['HTTP_ACCEPT' => 'application/json', 'CONTENT_TYPE' => 'PATCH' === $method ? 'application/merge-patch+json' : 'application/json'];
        if (null !== $token) {
            $server['HTTP_AUTHORIZATION'] = 'Bearer '.$token;
        }
        $this->client->request($method, $uri, server: $server, content: null === $payload ? null : json_encode($payload, \JSON_THROW_ON_ERROR));

        return json_decode((string) $this->client->getResponse()->getContent(), true) ?? [];
    }

    /**
     * Logs in through the API and keeps the token for the next calls.
     */
    private function loginWithToken(string $username = 'alice', string $password = self::PASSWORD): string
    {
        $data = $this->api('POST', '/api/auth/login', ['username' => $username, 'password' => $password, 'device' => 'Test phone'], token: null);
        self::assertResponseIsSuccessful();

        return $this->token = $data['token'];
    }
}
