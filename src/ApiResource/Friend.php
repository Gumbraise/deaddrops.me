<?php

namespace App\ApiResource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\GetCollection;
use App\State\Friend\FriendProvider;
use App\State\Friend\RemoveFriendProcessor;

#[ApiResource(
    shortName: 'Friend',
    operations: [
        new GetCollection(
            uriTemplate: '/friends',
            paginationEnabled: false,
            security: 'is_granted("ROLE_USER")',
            provider: FriendProvider::class,
        ),
        new Delete(
            uriTemplate: '/friends/{username}',
            requirements: ['username' => '[a-zA-Z0-9_.-]{1,32}'],
            description: 'Ends a friendship.',
            security: 'is_granted("ROLE_USER")',
            read: false,
            processor: RemoveFriendProcessor::class,
        ),
    ],
)]
final readonly class Friend
{
    public function __construct(
        #[ApiProperty(identifier: true)]
        public string $username,
        public ?string $avatarUrl,
        public \DateTimeImmutable $since,
    ) {
    }
}
