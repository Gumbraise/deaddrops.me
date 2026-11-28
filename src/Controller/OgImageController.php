<?php

namespace App\Controller;

use App\Seo\OgCardFactory;
use App\Seo\OgImageRenderer;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\Lock\LockFactory;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Open Graph images (link previews on social networks and chats), drawn on first request then kept on disk.
 * The cached file name contains a fingerprint of the content: a changed drop gets a new image.
 */
final class OgImageController extends AbstractController
{
    #[Route('/og/{slug}.png', name: 'app_og_image', requirements: ['slug' => 'home|about|guide|countries|country-[a-z]{2}|drop-\d+'], methods: ['GET'])]
    public function __invoke(
        string $slug,
        OgCardFactory $cards,
        OgImageRenderer $renderer,
        LockFactory $lockFactory,
        #[Autowire('%kernel.cache_dir%/og')] string $directory,
    ): BinaryFileResponse {
        $card = $cards->create($slug) ?? throw $this->createNotFoundException();
        $path = \sprintf('%s/%s-%s.png', $directory, $slug, $card->fingerprint());

        if (!is_file($path)) {
            // Several crawlers often ask for the same new image at once: draw it once.
            $lock = $lockFactory->createLock('og-image-'.$slug, ttl: 30);
            $lock->acquire(true);
            try {
                if (!is_file($path)) {
                    (new Filesystem())->dumpFile($path, $renderer->render($card));
                }
            } finally {
                $lock->release();
            }
        }

        $response = new BinaryFileResponse($path, headers: ['Content-Type' => 'image/png'], public: true, autoEtag: true);
        $response->setMaxAge(86400);
        $response->setSharedMaxAge(86400);

        return $response;
    }
}
