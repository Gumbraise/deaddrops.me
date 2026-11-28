<?php

namespace App\Mailer;

use App\Entity\User;
use App\Security\LoginContext;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use SymfonyCasts\Bundle\ResetPassword\Model\ResetPasswordToken;

/**
 * Account emails. Sending goes through Messenger (async transport), so it never slows a request down.
 */
final readonly class AccountMailer
{
    public function __construct(private MailerInterface $mailer)
    {
    }

    public function sendWelcome(User $user): void
    {
        $this->send($user, 'Welcome to deaddrops.me', 'emails/welcome.html.twig');
    }

    public function sendLoginNotification(User $user, LoginContext $login): void
    {
        $this->send($user, 'New login to your deaddrops.me account', 'emails/login_notification.html.twig', ['login' => $login]);
    }

    public function sendUsernameReminder(User $user): void
    {
        $this->send($user, 'Your deaddrops.me username', 'emails/username_reminder.html.twig');
    }

    public function sendResetPassword(User $user, ResetPasswordToken $resetToken): void
    {
        $this->send($user, 'Reset your deaddrops.me password', 'emails/reset_password.html.twig', ['resetToken' => $resetToken]);
    }

    /**
     * @param array<string, mixed> $context
     */
    private function send(User $user, string $subject, string $template, array $context = []): void
    {
        $email = (new TemplatedEmail())
            ->to(new Address($user->getEmail(), $user->getUsername()))
            ->subject($subject)
            ->htmlTemplate($template)
            ->context(['username' => $user->getUsername()] + $context);

        $this->mailer->send($email);
    }
}
