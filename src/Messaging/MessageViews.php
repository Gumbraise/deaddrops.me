<?php

namespace App\Messaging;

use App\ApiResource\ConversationView;
use App\ApiResource\MessageView;
use App\Entity\Conversation;
use App\Entity\Message;
use App\Entity\User;
use App\State\Friend\FriendViews;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final readonly class MessageViews
{
    public function __construct(
        private FriendViews $friendViews,
        private UrlGeneratorInterface $urlGenerator,
    ) {
    }

    public function message(Message $message): MessageView
    {
        return new MessageView(
            id: (int) $message->getId(),
            conversationId: (int) $message->getConversation()->getId(),
            sender: $message->getSender()->getUsername(),
            body: $message->getBody(),
            photoUrl: null === $message->getPhoto() ? null : $this->urlGenerator->generate('app_message_photo', ['id' => $message->getId()], UrlGeneratorInterface::ABSOLUTE_URL),
            createdAt: $message->getCreatedAt(),
            readAt: $message->getReadAt(),
        );
    }

    public function conversation(Conversation $conversation, User $viewer, ?Message $last, int $unread): ConversationView
    {
        return new ConversationView(
            id: (int) $conversation->getId(),
            with: $this->friendViews->user($conversation->other($viewer)),
            lastMessage: null === $last ? null : $this->message($last),
            unreadCount: $unread,
            updatedAt: $conversation->getLastMessageAt() ?? $conversation->getCreatedAt(),
        );
    }
}
