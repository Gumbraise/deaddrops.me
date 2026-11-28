<?php

namespace App\Security;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestMatcherInterface;

/**
 * Requests that carry a Bearer token: the mobile app, for the API and the pictures it shows.
 * They get their own stateless firewall, the website keeps its session.
 * Webhooks are left out: their "Authorization" header is a secret of the sender, checked by their parser.
 */
final readonly class BearerTokenRequestMatcher implements RequestMatcherInterface
{
    public function matches(Request $request): bool
    {
        return str_starts_with((string) $request->headers->get('Authorization'), 'Bearer ')
            && !str_starts_with($request->getPathInfo(), '/webhook/');
    }
}
