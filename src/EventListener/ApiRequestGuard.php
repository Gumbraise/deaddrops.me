<?php

namespace App\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Protects /api before anything else runs:
 *  - per-IP rate limiting;
 *  - the API authenticates with the website session cookie, so state-changing requests coming from another site
 *    are refused (CSRF). Browsers send Sec-Fetch-Site / Origin on such requests; non-browser clients send neither.
 */
#[AsEventListener(event: KernelEvents::REQUEST, priority: 20)]
final readonly class ApiRequestGuard
{
    public function __construct(
        #[Target('api_read')]
        private RateLimiterFactoryInterface $apiReadLimiter,
    )
    {
    }

    public function __invoke(RequestEvent $event): void
    {
        $request = $event->getRequest();
        if (!$event->isMainRequest() || !str_starts_with($request->getPathInfo(), '/api')) {
            return;
        }

        if (!$request->isMethodSafe() && !$this->isSameOrigin($request->headers->get('Sec-Fetch-Site'), $request->headers->get('Origin'), $request->getSchemeAndHttpHost())) {
            $event->setResponse($this->problem(Response::HTTP_FORBIDDEN, 'Forbidden', 'Cross-site requests are not allowed.'));

            return;
        }

        // Signed callbacks, all from the few addresses of Google: a limit per IP would only make them retry
        if (str_starts_with($request->getPathInfo(), '/api/webhooks/')) {
            return;
        }

        $limit = $this->apiReadLimiter->create($request->getClientIp() ?? 'unknown')->consume();
        if (!$limit->isAccepted()) {
            $response = $this->problem(Response::HTTP_TOO_MANY_REQUESTS, 'Too Many Requests', 'Slow down, please.');
            $response->headers->set('Retry-After', (string) max(1, $limit->getRetryAfter()->getTimestamp() - time()));
            $event->setResponse($response);
        }
    }

    private function isSameOrigin(?string $fetchSite, ?string $origin, string $host): bool
    {
        if (null !== $fetchSite) {
            return \in_array($fetchSite, ['same-origin', 'none'], true);
        }

        return null === $origin || $origin === $host;
    }

    private function problem(int $status, string $title, string $detail): JsonResponse
    {
        return new JsonResponse(
            ['type' => 'about:blank', 'title' => $title, 'status' => $status, 'detail' => $detail],
            $status,
            ['Content-Type' => 'application/problem+json'],
        );
    }
}
