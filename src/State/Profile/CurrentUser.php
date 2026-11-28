<?php

namespace App\State\Profile;

use App\Entity\User;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/**
 * The logged-in user, for processors behind "is_granted('ROLE_USER')".
 */
final readonly class CurrentUser
{
    public function __construct(
        private Security $security,
    ) {
    }

    public function get(): User
    {
        $user = $this->security->getUser();
        if (!$user instanceof User) {
            throw new AccessDeniedException();
        }

        return $user;
    }
}
