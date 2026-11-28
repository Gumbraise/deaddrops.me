<?php

namespace App\Controller;

use App\Repository\DeaddropRepository;
use App\Security\DeaddropVoter;
use App\Storage\DeaddropImageStorage;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class DeaddropImageController extends AbstractController
{
    #[Route('/deaddrops/images/{filename}', name: 'app_deaddrop_image', requirements: ['filename' => '[a-f0-9]{32}\.webp'], methods: ['GET'])]
    #[IsGranted(DeaddropVoter::VIEW_DETAILS)]
    public function __invoke(string $filename, DeaddropImageStorage $storage, DeaddropRepository $deaddropRepository): BinaryFileResponse
    {
        $deaddrop = $deaddropRepository->findOneByPicture($filename);
        if (null === $deaddrop || !$storage->exists($filename)) {
            throw $this->createNotFoundException();
        }
        // A paid drop shows its pictures once unlocked
        $this->denyAccessUnlessGranted(DeaddropVoter::VIEW_DETAILS, $deaddrop);

        $response = new BinaryFileResponse($storage->path($filename), headers: ['Content-Type' => 'image/webp'], autoEtag: true);
        $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_INLINE, $filename);
        // Members-only content: browser cache only, never shared caches.
        $response->setPrivate();
        $response->setMaxAge(86400);
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    }
}
