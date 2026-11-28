<?php

namespace App\State\Messaging;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\ApiResource\ConversationView;
use App\Messaging\ChatService;
use App\Messaging\MessageViews;
use App\Messaging\StartConversationInput;
use App\Repository\MessageRepository;
use App\Repository\UserRepository;
use App\State\Profile\CurrentUser;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * @implements ProcessorInterface<StartConversationInput, ConversationView>
 */
final readonly class StartConversationProcessor implements ProcessorInterface
{
    public function __construct(
        private CurrentUser $currentUser,
        private UserRepository $userRepository,
        private ChatService $chat,
        private MessageRepository $messageRepository,
        private MessageViews $views,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): ConversationView
    {
        $user = $this->currentUser->get();
        $other = $this->userRepository->findOneByUsername($data->username) ?? throw new NotFoundHttpException('Nobody uses this username.');

        try {
            $conversation = $this->chat->conversationWith($user, $other);
        } catch (\DomainException $e) {
            throw new ConflictHttpException($e->getMessage(), $e);
        }

        return $this->views->conversation($conversation, $user, $this->messageRepository->findLast($conversation), 0);
    }
}
