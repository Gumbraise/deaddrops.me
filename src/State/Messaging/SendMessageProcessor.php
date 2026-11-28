<?php

namespace App\State\Messaging;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\ApiResource\MessageView;
use App\Messaging\ChatService;
use App\Messaging\MessageViews;
use App\Messaging\SendMessageInput;
use App\State\Profile\CurrentUser;
use App\Storage\InvalidImageException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/**
 * @implements ProcessorInterface<SendMessageInput, MessageView>
 */
final readonly class SendMessageProcessor implements ProcessorInterface
{
    public function __construct(
        private CurrentUser $currentUser,
        private ConversationLookup $lookup,
        private ChatService $chat,
        private MessageViews $views,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): MessageView
    {
        $user = $this->currentUser->get();
        $conversation = $this->lookup->forUser((int) ($uriVariables['conversationId'] ?? 0), $user);

        try {
            $message = $this->chat->send($conversation, $user, $data->body, null === $data->photo ? null : (string) file_get_contents($data->photo->getPathname()));
        } catch (InvalidImageException|\DomainException $e) {
            throw new UnprocessableEntityHttpException($e->getMessage(), $e);
        }

        return $this->views->message($message);
    }
}
