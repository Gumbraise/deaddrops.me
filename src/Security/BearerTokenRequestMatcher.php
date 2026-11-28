<?php

namespace App\Security;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestMatcherInterface;

/**
 * API requests that carry a Bearer token: the mobile app. They get their own stateless firewall,
 * the website keeps its session.
 */
final readonly class BearerTokenRequestMatcher implements RequestMatcherInterface
{
    public function matches(Request $request): bool
    {
        return str_starts_with($request->getPathInfo(), '/api/')
            && str_starts_with((string) $request->headers->get('Authorization'), 'Bearer ');
    }
}
