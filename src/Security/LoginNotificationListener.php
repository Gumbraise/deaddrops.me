<?php

namespace App\Security;

use App\Entity\User;
use App\Mailer\AccountMailer;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Security\Http\Authenticator\Passport\Credentials\PasswordCredentials;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;

/**
 * Emails the user on every login made with their password, with the browser, system, device and IP used.
 * Remember-me logins and the automatic login after registration are not notified.
 */
#[AsEventListener]
final readonly class LoginNotificationListener
{
    public function __construct(
        private LoginContextFactory $loginContextFactory,
        private AccountMailer $mailer,
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function __invoke(LoginSuccessEvent $event): void
    {
        $user = $event->getUser();
        if (!$user instanceof User || !$event->getPassport()->hasBadge(PasswordCredentials::class)) {
            return;
        }

        $login = $this->loginContextFactory->fromRequest($event->getRequest());

        $user->setLastLoginAt($login->at);
        $this->entityManager->flush();

        $this->mailer->sendLoginNotification($user, $login);
    }
}
