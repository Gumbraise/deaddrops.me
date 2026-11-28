<?php

namespace App\Auth\Social;

/**
 * Who the provider says the user is, once their token is verified.
 */
final readonly class SocialIdentity
{
    public function __construct(
        public SocialProvider $provider,
        /** The stable identifier of the account at the provider. */
        public string $subject,
        public ?string $email,
        public bool $emailVerified,
        public ?string $name = null,
    ) {
    }
}
