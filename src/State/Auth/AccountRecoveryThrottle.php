<?php

namespace App\State\Auth;

use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;

/**
 * Limits recovery emails per address and IP. Over the limit, the request is silently ignored:
 * the answer must not tell whether an account exists.
 */
final readonly class AccountRecoveryThrottle
{
    public function __construct(
        private RequestStack $requestStack,
        #[Target('account_recovery')]
        private RateLimiterFactoryInterface $limiter,
    ) {
    }

    public function allow(string $email): bool
    {
        $key = mb_strtolower(trim($email)).'-'.($this->requestStack->getMainRequest()?->getClientIp() ?? 'unknown');

        return $this->limiter->create($key)->consume()->isAccepted();
    }
}
