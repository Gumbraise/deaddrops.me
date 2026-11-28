<?php

namespace App\Security;

use App\Entity\User;
use App\Mailer\AccountMailer;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;

/**
 * Records a login and emails the user about it, with the browser, system, device and IP used.
 */
final readonly class LoginNotifier
{
    public function __construct(
        private LoginContextFactory $loginContextFactory,
        private AccountMailer $mailer,
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function notify(User $user, Request $request): void
    {
        $login = $this->loginContextFactory->fromRequest($request);

        $user->setLastLoginAt($login->at);
        $this->entityManager->flush();

        $this->mailer->sendLoginNotification($user, $login);
    }
}
