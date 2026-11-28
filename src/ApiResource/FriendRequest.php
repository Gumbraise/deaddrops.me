<?php

namespace App\ApiResource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use App\Friend\FriendRequestInput;
use App\State\Friend\AcceptFriendRequestProcessor;
use App\State\Friend\FriendRequestProvider;
use App\State\Friend\RemoveFriendRequestProcessor;
use App\State\Friend\SendFriendRequestProcessor;

#[ApiResource(
    shortName: 'FriendRequest',
    operations: [
        new GetCollection(
            uriTemplate: '/friend-requests',
            description: 'Pending requests, received and sent.',
            paginationEnabled: false,
            security: 'is_granted("ROLE_USER")',
            provider: FriendRequestProvider::class,
        ),
        new Post(
            uriTemplate: '/friend-requests',
            description: 'Asks someone, by username or friend code, to be friends. If they already asked you, you become friends.',
            security: 'is_granted("ROLE_USER")',
            input: FriendRequestInput::class,
            read: false,
            processor: SendFriendRequestProcessor::class,
        ),
        new Post(
            uriTemplate: '/friend-requests/{id}/accept',
            status: 200,
            requirements: ['id' => '\d+'],
            security: 'is_granted("ROLE_USER")',
            input: false,
            read: false,
            deserialize: false,
            processor: AcceptFriendRequestProcessor::class,
        ),
        new Delete(
            uriTemplate: '/friend-requests/{id}',
            requirements: ['id' => '\d+'],
            description: 'Declines a request received, or cancels a request sent.',
            security: 'is_granted("ROLE_USER")',
            read: false,
            processor: RemoveFriendRequestProcessor::class,
        ),
    ],
)]
final readonly class FriendRequest
{
    public function __construct(
        #[ApiProperty(identifier: true)]
        public int $id,
        #[ApiProperty(description: '"incoming" (they asked you) or "outgoing" (you asked them).')]
        public string $direction,
        #[ApiProperty(description: '"pending", or "accepted" when the request made you friends.')]
        public string $status,
        public UserSummary $user,
        public \DateTimeImmutable $createdAt,
    ) {
    }
}
