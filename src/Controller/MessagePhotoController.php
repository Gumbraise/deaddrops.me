<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\MessageRepository;
use App\Storage\DeaddropImageStorage;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Pictures sent in private messages, only for the two people of the conversation.
 */
final class MessagePhotoController extends AbstractController
{
    #[Route('/messages/{id}/photo', name: 'app_message_photo', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function __invoke(int $id, #[CurrentUser] User $user, MessageRepository $messageRepository, DeaddropImageStorage $storage): BinaryFileResponse
    {
        $message = $messageRepository->find($id);
        $photo = $message?->getPhoto();
        if (null === $message || null === $photo || !$message->getConversation()->involves($user) || !$storage->exists($photo)) {
            throw $this->createNotFoundException();
        }

        $response = new BinaryFileResponse($storage->path($photo), headers: ['Content-Type' => 'image/webp'], autoEtag: true);
        $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_INLINE, $photo);
        $response->setPrivate();
        $response->setMaxAge(86400);
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    }
}
