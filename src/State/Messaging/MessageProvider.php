<?php

namespace App\State\Messaging;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\ApiResource\MessageView;
use App\Entity\Message;
use App\Messaging\MessageViews;
use App\Repository\MessageRepository;
use App\State\Profile\CurrentUser;

/**
 * @implements ProviderInterface<MessageView>
 */
final readonly class MessageProvider implements ProviderInterface
{
    public function __construct(
        private CurrentUser $currentUser,
        private ConversationLookup $lookup,
        private MessageRepository $messageRepository,
        private MessageViews $views,
    ) {
    }

    /**
     * @return list<MessageView>
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        $conversation = $this->lookup->forUser((int) ($uriVariables['conversationId'] ?? 0), $this->currentUser->get());
        $before = $operation->getParameters()?->get('before')?->getValue();

        return array_map(
            fn (Message $message): MessageView => $this->views->message($message),
            $this->messageRepository->findPage($conversation, \is_int($before) ? $before : null),
        );
    }
}
