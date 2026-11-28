<?php

namespace App\Billing\RevenueCat;

use Symfony\Component\HttpFoundation\ChainRequestMatcher;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestMatcher\IsJsonRequestMatcher;
use Symfony\Component\HttpFoundation\RequestMatcher\MethodRequestMatcher;
use Symfony\Component\HttpFoundation\RequestMatcherInterface;
use Symfony\Component\RemoteEvent\RemoteEvent;
use Symfony\Component\Webhook\Client\AbstractRequestParser;
use Symfony\Component\Webhook\Exception\RejectWebhookException;

/**
 * Webhook of RevenueCat (/webhook/revenuecat). It authenticates with the "Authorization" header
 * set in its dashboard, which must equal REVENUECAT_WEBHOOK_SECRET.
 *
 * @see https://www.revenuecat.com/docs/integrations/webhooks
 */
final class RevenueCatRequestParser extends AbstractRequestParser
{
    protected function getRequestMatcher(): RequestMatcherInterface
    {
        return new ChainRequestMatcher([
            new MethodRequestMatcher('POST'),
            new IsJsonRequestMatcher(),
        ]);
    }

    protected function doParse(Request $request, #[\SensitiveParameter] string $secret): ?RemoteEvent
    {
        if ('' === $secret || !hash_equals($secret, (string) $request->headers->get('Authorization'))) {
            throw new RejectWebhookException(401, 'Invalid authorization.');
        }

        $event = $request->toArray()['event'] ?? null;
        if (!\is_array($event) || !\is_string($event['type'] ?? null) || !\is_string($event['id'] ?? null)) {
            throw new RejectWebhookException(406, 'The payload has no event.');
        }

        return new RemoteEvent($event['type'], $event['id'], $event);
    }
}
