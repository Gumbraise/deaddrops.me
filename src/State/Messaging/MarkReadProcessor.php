<?php

namespace App\State\Messaging;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Messaging\ChatService;
use App\State\Profile\CurrentUser;

/**
 * @implements ProcessorInterface<mixed, null>
 */
final readonly class MarkReadProcessor implements ProcessorInterface
{
    public function __construct(
        private CurrentUser $currentUser,
        private ConversationLookup $lookup,
        private ChatService $chat,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): null
    {
        $user = $this->currentUser->get();
        $this->chat->markRead($this->lookup->forUser((int) ($uriVariables['id'] ?? 0), $user), $user);

        return null;
    }
}
