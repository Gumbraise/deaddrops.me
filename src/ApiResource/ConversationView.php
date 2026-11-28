<?php

namespace App\ApiResource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use App\Messaging\StartConversationInput;
use App\State\Messaging\ConversationProvider;
use App\State\Messaging\MarkReadProcessor;
use App\State\Messaging\StartConversationProcessor;

/**
 * A private conversation with another member.
 */
#[ApiResource(
    shortName: 'Conversation',
    operations: [
        new GetCollection(
            uriTemplate: '/conversations',
            description: 'Conversations with messages, latest first.',
            paginationEnabled: false,
            security: 'is_granted("ROLE_USER")',
            provider: ConversationProvider::class,
        ),
        new Post(
            uriTemplate: '/conversations',
            status: 200,
            description: 'Opens the conversation with a member, created on first use.',
            security: 'is_granted("ROLE_USER")',
            input: StartConversationInput::class,
            read: false,
            processor: StartConversationProcessor::class,
        ),
        new Post(
            uriTemplate: '/conversations/{id}/read',
            status: 204,
            requirements: ['id' => '\d+'],
            description: 'Marks the messages received in the conversation as read.',
            security: 'is_granted("ROLE_USER")',
            input: false,
            output: false,
            read: false,
            deserialize: false,
            processor: MarkReadProcessor::class,
        ),
    ],
)]
final readonly class ConversationView
{
    public function __construct(
        #[ApiProperty(identifier: true)]
        public int $id,
        public UserSummary $with,
        #[ApiProperty(readableLink: true)]
        public ?MessageView $lastMessage,
        public int $unreadCount,
        public \DateTimeImmutable $updatedAt,
    ) {
    }
}
