<?php

namespace App\State\Messaging;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\ApiResource\ConversationView;
use App\Messaging\MessageViews;
use App\Repository\ConversationRepository;
use App\Repository\MessageRepository;
use App\State\Profile\CurrentUser;

/**
 * @implements ProviderInterface<ConversationView>
 */
final readonly class ConversationProvider implements ProviderInterface
{
    public function __construct(
        private CurrentUser $currentUser,
        private ConversationRepository $conversationRepository,
        private MessageRepository $messageRepository,
        private MessageViews $views,
    ) {
    }

    /**
     * @return list<ConversationView>
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        $user = $this->currentUser->get();

        return array_map(fn (array $row): ConversationView => $this->views->conversation(
            $row['conversation'],
            $user,
            $this->messageRepository->findLast($row['conversation']),
            $row['unread'],
        ), $this->conversationRepository->findForUser($user));
    }
}
