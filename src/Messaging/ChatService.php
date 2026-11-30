<?php

namespace App\Messaging;

use App\Deaddrop\RateLimitExceededException;
use App\Entity\Conversation;
use App\Entity\Message;
use App\Entity\User;
use App\Event\MessageSent;
use App\Repository\ConversationRepository;
use App\Repository\MessageRepository;
use App\Repository\UserBlockRepository;
use App\Storage\DeaddropImageStorage;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * Private messages between members, delivered live through Mercure.
 */
final readonly class ChatService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private ConversationRepository $conversationRepository,
        private MessageRepository $messageRepository,
        private UserBlockRepository $blockRepository,
        private DeaddropImageStorage $imageStorage,
        private Realtime $realtime,
        private MessageViews $views,
        #[Target('message_send')]
        private RateLimiterFactoryInterface $sendLimiter,
        private EventDispatcherInterface $eventDispatcher,
    ) {
    }

    /**
     * The conversation between two members, created on first use.
     */
    public function conversationWith(User $user, User $other): Conversation
    {
        if ($user === $other) {
            throw new \DomainException('You cannot write to yourself.');
        }
        if ($this->blockRepository->existsBetween($user, $other)) {
            throw new \DomainException(\sprintf('You cannot write to @%s.', $other->getUsername()));
        }

        $conversation = $this->conversationRepository->findBetween($user, $other);
        if (null === $conversation) {
            $conversation = new Conversation($user, $other);
            $this->entityManager->persist($conversation);
            $this->entityManager->flush();
        }

        return $conversation;
    }

    /**
     * @param string|null $photo raw image contents
     *
     * @throws RateLimitExceededException
     * @throws \App\Storage\InvalidImageException
     */
    public function send(Conversation $conversation, User $sender, ?string $body, ?string $photo = null): Message
    {
        $body = null === $body ? null : trim($body);
        if (('' === $body || null === $body) && null === $photo) {
            throw new \DomainException('Write a message or add a photo.');
        }
        $other = $conversation->other($sender);
        if ($this->blockRepository->existsBetween($sender, $other)) {
            throw new \DomainException(\sprintf('You cannot write to @%s.', $other->getUsername()));
        }

        $limit = $this->sendLimiter->create('user-'.$sender->getId())->consume();
        if (!$limit->isAccepted()) {
            throw new RateLimitExceededException($limit->getRetryAfter());
        }

        $message = new Message($conversation, $sender, '' === $body ? null : $body);
        if (null !== $photo) {
            $message->setPhoto($this->imageStorage->store($photo));
        }
        $conversation->touch($message->getCreatedAt());

        try {
            $this->entityManager->persist($message);
            $this->entityManager->flush();
        } catch (\Throwable $e) {
            if (null !== $message->getPhoto()) {
                $this->imageStorage->remove($message->getPhoto());
            }

            throw $e;
        }

        $view = $this->views->message($message);
        foreach ($conversation->getParticipants() as $participant) {
            $this->realtime->push($participant, 'message', ['message' => $view]);
        }
        $this->eventDispatcher->dispatch(new MessageSent($message));

        return $message;
    }

    /**
     * Marks what the reader received as read, and tells the sender.
     */
    public function markRead(Conversation $conversation, User $reader): void
    {
        $at = new \DateTimeImmutable();
        if (0 === $this->messageRepository->markRead($conversation, $reader, $at)) {
            return;
        }

        $this->realtime->push($conversation->other($reader), 'read', [
            'conversationId' => $conversation->getId(),
            'reader' => $reader->getUsername(),
            'readAt' => $at->format(\DATE_ATOM),
        ]);
    }
}
