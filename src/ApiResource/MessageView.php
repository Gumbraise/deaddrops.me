<?php

namespace App\ApiResource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Link;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\QueryParameter;
use App\Messaging\SendMessageInput;
use App\State\Messaging\MessageProvider;
use App\State\Messaging\SendMessageProcessor;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * A private message. New messages also arrive live through Mercure (see /realtime/token).
 */
#[ApiResource(
    shortName: 'Message',
    operations: [
        new GetCollection(
            uriTemplate: '/conversations/{conversationId}/messages',
            uriVariables: ['conversationId' => new Link(fromClass: ConversationView::class)],
            requirements: ['conversationId' => '\d+'],
            description: 'Messages, newest first, 50 at a time.',
            paginationEnabled: false,
            security: 'is_granted("ROLE_USER")',
            provider: MessageProvider::class,
            parameters: [
                'before' => new QueryParameter(
                    schema: ['type' => 'integer'],
                    description: 'Only messages older than this message id, to load more.',
                    constraints: [new Assert\Positive()],
                    castToNativeType: true,
                ),
            ],
        ),
        new Post(
            uriTemplate: '/conversations/{conversationId}/messages',
            uriVariables: ['conversationId' => new Link(fromClass: ConversationView::class)],
            requirements: ['conversationId' => '\d+'],
            description: 'Sends a message. JSON, or multipart/form-data with a "photo".',
            inputFormats: ['json' => ['application/json'], 'jsonld' => ['application/ld+json'], 'multipart' => ['multipart/form-data']],
            security: 'is_granted("ROLE_USER")',
            input: SendMessageInput::class,
            read: false,
            processor: SendMessageProcessor::class,
        ),
    ],
)]
final readonly class MessageView
{
    public function __construct(
        #[ApiProperty(identifier: true)]
        public int $id,
        public int $conversationId,
        #[ApiProperty(description: 'Username of the sender.')]
        public string $sender,
        public ?string $body,
        #[ApiProperty(description: 'Open it with the token, like the other pictures.')]
        public ?string $photoUrl,
        public \DateTimeImmutable $createdAt,
        public ?\DateTimeImmutable $readAt,
    ) {
    }
}
