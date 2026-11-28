<?php

namespace App\Auth;

use App\Auth\Social\SocialIdentity;
use App\Entity\User;
use App\Mailer\AccountMailer;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use SymfonyCasts\Bundle\ResetPassword\Exception\ResetPasswordExceptionInterface;
use SymfonyCasts\Bundle\ResetPassword\ResetPasswordHelperInterface;

/**
 * Account operations shared by the website and the mobile API.
 */
final readonly class AccountManager
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserRepository $userRepository,
        private UserPasswordHasherInterface $passwordHasher,
        private UsernameGenerator $usernameGenerator,
        private ResetPasswordHelperInterface $resetPasswordHelper,
        private AccountMailer $mailer,
    ) {
    }

    /**
     * Saves a new account whose fields were validated, and welcomes the user.
     */
    public function register(User $user, string $plainPassword): User
    {
        $user->setPassword($this->passwordHasher->hashPassword($user, $plainPassword));
        $user->acceptTerms();

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        $this->mailer->sendWelcome($user);

        return $user;
    }

    /**
     * The user of a provider account: already linked, found by its verified email, or created.
     *
     * @return array{0: User, 1: bool} the user, and whether the account was just created
     *
     * @throws MissingEmailException when a new account must be created and the provider shared no email
     */
    public function fromSocialIdentity(SocialIdentity $identity): array
    {
        $user = $this->userRepository->findOneBySocialId($identity->provider, $identity->subject);
        if (null !== $user) {
            return [$user, false];
        }

        if (null !== $identity->email && $identity->emailVerified) {
            $user = $this->userRepository->findOneByEmail($identity->email);
            if (null !== $user) {
                $user->setSocialId($identity->provider, $identity->subject);
                $this->entityManager->flush();

                return [$user, false];
            }
        }

        if (null === $identity->email) {
            throw new MissingEmailException(\sprintf('%s did not share your email address. Allow it to create your account.', $identity->provider->label()));
        }

        $user = (new User())
            ->setEmail($identity->email)
            ->setUsername($this->usernameGenerator->generate($identity->name, $identity->email))
            ->setSocialId($identity->provider, $identity->subject);
        // No password: the user can set one with "forgot password".
        $user->setPassword($this->passwordHasher->hashPassword($user, bin2hex(random_bytes(32))));
        $user->acceptTerms();

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        $this->mailer->sendWelcome($user);

        return [$user, true];
    }

    /**
     * Sends a reset link. Says nothing about whether the account exists.
     */
    public function requestPasswordReset(string $email): void
    {
        $user = $this->userRepository->findOneByEmail($email);
        if (null === $user) {
            return;
        }

        try {
            $resetToken = $this->resetPasswordHelper->generateResetToken($user);
        } catch (ResetPasswordExceptionInterface) {
            // A link was already sent recently.
            return;
        }

        $this->mailer->sendResetPassword($user, $resetToken);
    }

    /**
     * Emails the username of the account. Says nothing about whether the account exists.
     */
    public function remindUsername(string $email): void
    {
        $user = $this->userRepository->findOneByEmail($email);
        if (null !== $user) {
            $this->mailer->sendUsernameReminder($user);
        }
    }
}
