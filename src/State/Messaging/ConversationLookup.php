<?php

namespace App\State\Messaging;

use App\Entity\Conversation;
use App\Entity\User;
use App\Repository\ConversationRepository;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Finds a conversation the user takes part in; others are reported as missing.
 */
final readonly class ConversationLookup
{
    public function __construct(
        private ConversationRepository $conversationRepository,
    ) {
    }

    public function forUser(int $id, User $user): Conversation
    {
        $conversation = $this->conversationRepository->find($id);
        if (null === $conversation || !$conversation->involves($user)) {
            throw new NotFoundHttpException('Conversation not found.');
        }

        return $conversation;
    }
}
