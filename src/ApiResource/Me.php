<?php

namespace App\ApiResource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use App\State\MeProvider;

/**
 * The logged-in user.
 */
#[ApiResource(
    shortName: 'Me',
    operations: [
        new Get(
            uriTemplate: '/me',
            security: 'is_granted("ROLE_USER")',
            provider: MeProvider::class,
        ),
    ],
)]
final readonly class Me
{
    public function __construct(
        #[ApiProperty(identifier: true)]
        public int $id,
        public string $username,
        public string $email,
        public \DateTimeImmutable $createdAt,
        #[ApiProperty(description: 'Whether the user wants news, tips and offers by email.')]
        public bool $marketingOptIn,
    ) {
    }
}
