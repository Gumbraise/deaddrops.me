<?php

namespace App\Profile;

use App\Entity\Deaddrop;
use App\Entity\User;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Absolute URLs of the pictures the mobile app shows.
 */
final readonly class PictureUrls
{
    public function __construct(
        private UrlGeneratorInterface $urlGenerator,
    ) {
    }

    public function avatar(User $user): ?string
    {
        $avatar = $user->getAvatar();

        return null === $avatar ? null : $this->urlGenerator->generate('app_avatar', ['filename' => $avatar], UrlGeneratorInterface::ABSOLUTE_URL);
    }

    /**
     * The first picture of a drop. Members only, like every drop picture.
     */
    public function deaddropCover(Deaddrop $deaddrop): ?string
    {
        $image = $deaddrop->getImages()->first();

        return false === $image ? null : $this->urlGenerator->generate('app_deaddrop_image', ['filename' => $image->getFilename()], UrlGeneratorInterface::ABSOLUTE_URL);
    }
}
