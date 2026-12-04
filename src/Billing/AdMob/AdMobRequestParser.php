<?php

namespace App\Billing\AdMob;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestMatcher\MethodRequestMatcher;
use Symfony\Component\HttpFoundation\RequestMatcherInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\RemoteEvent\RemoteEvent;
use Symfony\Component\Webhook\Client\AbstractRequestParser;
use Symfony\Component\Webhook\Exception\RejectWebhookException;

/**
 * Server-side verification of the rewarded ads (/webhook/admob): a GET signed by Google, so there is no secret.
 */
final class AdMobRequestParser extends AbstractRequestParser
{
    public function __construct(
        private readonly SsvSignatureVerifier $verifier,
    ) {
    }

    /**
     * AdMob wants a 200, and retries otherwise.
     */
    public function createSuccessfulResponse(?Request $request = null): Response
    {
        return new Response('', 200);
    }

    protected function getRequestMatcher(): RequestMatcherInterface
    {
        return new MethodRequestMatcher('GET');
    }

    protected function doParse(Request $request, #[\SensitiveParameter] string $secret): ?RemoteEvent
    {
        // Not getQueryString(), which sorts the parameters
        if (!$this->verifier->isValid((string) $request->server->get('QUERY_STRING'))) {
            throw new RejectWebhookException(403, 'Invalid signature.');
        }
        $payload = $request->query->all();

        return new RemoteEvent('reward', (string) ($payload['transaction_id'] ?? 'unknown'), $payload);
    }
}
