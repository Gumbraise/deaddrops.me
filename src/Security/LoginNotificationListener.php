<?php

namespace App\Security;

use App\Entity\User;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Security\Http\Authenticator\Passport\Credentials\PasswordCredentials;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;

/**
 * Emails the user on every login made with their password on the website.
 * Remember-me logins, the automatic login after registration and API tokens are not notified;
 * the mobile app logins are notified by the API when the token is issued.
 */
#[AsEventListener]
final readonly class LoginNotificationListener
{
    public function __construct(
        private LoginNotifier $notifier,
    ) {
    }

    public function __invoke(LoginSuccessEvent $event): void
    {
        $user = $event->getUser();
        if (!$user instanceof User || !$event->getPassport()->hasBadge(PasswordCredentials::class)) {
            return;
        }

        $this->notifier->notify($user, $event->getRequest());
    }
}
