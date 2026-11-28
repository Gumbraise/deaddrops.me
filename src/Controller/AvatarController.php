<?php

namespace App\Controller;

use App\Repository\UserRepository;
use App\Storage\DeaddropImageStorage;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Profile photos are public, like usernames. Only files that are someone's profile photo are served.
 */
final class AvatarController extends AbstractController
{
    #[Route('/avatars/{filename}', name: 'app_avatar', requirements: ['filename' => '[a-f0-9]{32}\.webp'], methods: ['GET'])]
    public function __invoke(string $filename, UserRepository $userRepository, DeaddropImageStorage $storage): BinaryFileResponse
    {
        if (null === $userRepository->findOneBy(['avatar' => $filename]) || !$storage->exists($filename)) {
            throw $this->createNotFoundException();
        }

        $response = new BinaryFileResponse($storage->path($filename), headers: ['Content-Type' => 'image/webp'], autoEtag: true);
        $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_INLINE, $filename);
        // A new photo gets a new file name: the old URL can be cached for long.
        $response->setPublic();
        $response->setMaxAge(31536000);
        $response->setImmutable();
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    }
}
