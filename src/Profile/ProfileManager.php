<?php

namespace App\Profile;

use App\Entity\User;
use App\Storage\DeaddropImageStorage;
use Doctrine\ORM\EntityManagerInterface;

final readonly class ProfileManager
{
    private const int AVATAR_SIZE = 512;

    public function __construct(
        private EntityManagerInterface $entityManager,
        private DeaddropImageStorage $imageStorage,
    ) {
    }

    /**
     * @param string|null $bytes raw image contents, null to remove the photo
     *
     * @throws \App\Storage\InvalidImageException
     */
    public function changeAvatar(User $user, ?string $bytes): void
    {
        $previous = $user->getAvatar();
        $user->setAvatar(null === $bytes ? null : $this->imageStorage->store($bytes, square: true, maxDimension: self::AVATAR_SIZE));
        $this->entityManager->flush();

        if (null !== $previous) {
            $this->imageStorage->remove($previous);
        }
    }

    /**
     * Deletes the account and what belongs only to it (tokens, friendships, messages, photo).
     * Drops and logbook entries stay, without the username.
     */
    public function deleteAccount(User $user): void
    {
        $avatar = $user->getAvatar();
        foreach ($this->ownedPictures($user) as $filename) {
            $this->imageStorage->remove($filename);
        }

        $this->entityManager->remove($user);
        $this->entityManager->flush();

        if (null !== $avatar) {
            $this->imageStorage->remove($avatar);
        }
    }

    /**
     * Pictures removed with the account, other than the profile photo.
     *
     * @return list<string>
     */
    private function ownedPictures(User $user): array
    {
        return [];
    }
}
