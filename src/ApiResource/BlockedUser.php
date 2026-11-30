<?php

namespace App\ApiResource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use App\State\Moderation\BlockedUserProvider;
use App\State\Moderation\BlockUserProcessor;
use App\State\Moderation\UnblockUserProcessor;

/**
 * A member you blocked: you no longer see their logbook entries, and neither of you can write to the other or ask
 * to be friends.
 */
#[ApiResource(
    shortName: 'BlockedUser',
    operations: [
        new GetCollection(
            uriTemplate: '/blocks',
            paginationEnabled: false,
            security: 'is_granted("ROLE_USER")',
            provider: BlockedUserProvider::class,
        ),
        new Post(
            uriTemplate: '/users/{username}/block',
            status: 204,
            requirements: ['username' => '[a-zA-Z0-9_.-]{1,32}'],
            description: 'Blocks a member. Ends the friendship if any.',
            security: 'is_granted("ROLE_USER")',
            input: false,
            output: false,
            read: false,
            deserialize: false,
            processor: BlockUserProcessor::class,
        ),
        new Delete(
            uriTemplate: '/users/{username}/block',
            requirements: ['username' => '[a-zA-Z0-9_.-]{1,32}'],
            description: 'Unblocks a member.',
            security: 'is_granted("ROLE_USER")',
            read: false,
            processor: UnblockUserProcessor::class,
        ),
    ],
)]
final readonly class BlockedUser
{
    public function __construct(
        #[ApiProperty(identifier: true)]
        public string $username,
        public ?string $avatarUrl,
        #[ApiProperty(description: 'When you blocked them.')]
        public \DateTimeImmutable $since,
    ) {
    }
}
