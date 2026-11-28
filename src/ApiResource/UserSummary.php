<?php

namespace App\ApiResource;

/**
 * Another member, as shown next to their content. Never includes the email address.
 */
final readonly class UserSummary
{
    public function __construct(
        public string $username,
        public ?string $avatarUrl,
    ) {
    }
}
