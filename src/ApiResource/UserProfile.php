<?php

namespace App\ApiResource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use App\State\Friend\UserProfileProvider;

/**
 * Another member's profile. Members only.
 */
#[ApiResource(
    shortName: 'UserProfile',
    operations: [
        new Get(
            uriTemplate: '/users/{username}',
            requirements: ['username' => '[a-zA-Z0-9_.-]{1,32}'],
            security: 'is_granted("ROLE_USER")',
            provider: UserProfileProvider::class,
        ),
    ],
)]
final readonly class UserProfile
{
    public function __construct(
        #[ApiProperty(identifier: true)]
        public string $username,
        public ?string $avatarUrl,
        public \DateTimeImmutable $joinedAt,
        #[ApiProperty(description: 'Published drops they added.')]
        public int $publishedCount,
        #[ApiProperty(description: 'Drops they found.')]
        public int $foundCount,
        #[ApiProperty(description: '"self", "friends", "outgoing" (you asked), "incoming" (they asked) or "none".')]
        public string $friendship,
        #[ApiProperty(description: 'The pending request, to accept or cancel it.')]
        public ?int $friendRequestId,
        #[ApiProperty(description: 'Since when you are friends.')]
        public ?\DateTimeImmutable $friendsSince,
        #[ApiProperty(description: 'Whether you blocked them.')]
        public bool $blocked = false,
    ) {
    }
}
