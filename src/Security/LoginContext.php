<?php

namespace App\Security;

/**
 * What we tell a user about a new login to their account.
 */
final readonly class LoginContext
{
    public function __construct(
        public \DateTimeImmutable $at,
        public ?string $ipAddress,
        public string $browser,
        public string $operatingSystem,
        public string $device,
    ) {
    }
}
