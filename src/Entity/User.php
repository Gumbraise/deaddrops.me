<?php

namespace App\Entity;

use App\Auth\Social\SocialProvider;
use App\Repository\UserRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: '`user`')]
#[ORM\UniqueConstraint(name: 'uniq_user_email', fields: ['email'])]
#[ORM\UniqueConstraint(name: 'uniq_user_username', fields: ['username'])]
#[ORM\UniqueConstraint(name: 'uniq_user_friend_code', fields: ['friendCode'])]
#[ORM\UniqueConstraint(name: 'uniq_user_apple', fields: ['appleId'])]
#[ORM\UniqueConstraint(name: 'uniq_user_google', fields: ['googleId'])]
#[ORM\UniqueConstraint(name: 'uniq_user_facebook', fields: ['facebookId'])]
#[UniqueEntity(fields: ['email'], message: 'An account already exists with this email.')]
#[UniqueEntity(fields: ['username'], message: 'This username is already taken.')]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180)]
    #[Assert\NotBlank]
    #[Assert\Email]
    #[Assert\Length(max: 180)]
    private string $email = '';

    #[ORM\Column(length: 32)]
    #[Assert\NotBlank]
    #[Assert\Length(min: 3, max: 32)]
    #[Assert\Regex(pattern: '/^[a-zA-Z0-9_.-]+$/', message: 'Use only letters, numbers, dots, dashes and underscores.')]
    private string $username = '';

    /** @var list<string> */
    #[ORM\Column(type: Types::JSON)]
    private array $roles = [];

    #[ORM\Column]
    private string $password = '';

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $lastLoginAt = null;

    /** When the user accepted the terms of use and the privacy policy. */
    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $termsAcceptedAt = null;

    /** File name of the profile photo, in the picture storage. */
    #[ORM\Column(length: 40, nullable: true)]
    private ?string $avatar = null;

    /** Short code to give to friends, shown as XXXX-XXXX and in a QR code. */
    #[ORM\Column(length: 8)]
    private string $friendCode;

    /** Accounts at the sign-in providers, as the identifier ("sub") each provider gives. */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $appleId = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $googleId = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $facebookId = null;

    /** Whether the user wants news, tips and offers by email. */
    #[ORM\Column(options: ['default' => false])]
    private bool $marketingOptIn = false;

    /** Sum of the token transactions, kept here to read it without adding them up. */
    #[ORM\Column(options: ['default' => 0])]
    private int $tokenBalance = 0;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $stripeCustomerId = null;

    private const string BILLING_NAMESPACE = '6f1c3e2a-8d4b-5a7e-9c1f-2b3d4e5f6a7b';

    /** No 0/O, 1/I: codes are read aloud and typed. */
    public const string FRIEND_CODE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->friendCode = self::generateFriendCode();
    }

    public static function generateFriendCode(): string
    {
        $code = '';
        for ($i = 0; $i < 8; ++$i) {
            $code .= self::FRIEND_CODE_ALPHABET[random_int(0, \strlen(self::FRIEND_CODE_ALPHABET) - 1)];
        }

        return $code;
    }

    /**
     * "abcd-efgh", "ABCDEFGH" or a scanned "deaddrops://friend/ABCDEFGH" give "ABCDEFGH".
     */
    public static function normalizeFriendCode(string $input): string
    {
        $input = strtoupper(trim($input));
        if (preg_match('#/FRIEND/([A-Z0-9-]+)$#', $input, $match)) {
            $input = $match[1];
        }

        return str_replace(['-', ' '], '', $input);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = mb_strtolower(trim($email));

        return $this;
    }

    public function getUsername(): string
    {
        return $this->username;
    }

    public function setUsername(string $username): static
    {
        $this->username = trim($username);

        return $this;
    }

    public function getUserIdentifier(): string
    {
        return $this->email;
    }

    /**
     * @return list<string>
     */
    public function getRoles(): array
    {
        $roles = $this->roles;
        $roles[] = 'ROLE_USER';

        return array_values(array_unique($roles));
    }

    /**
     * @param list<string> $roles
     */
    public function setRoles(array $roles): static
    {
        $this->roles = $roles;

        return $this;
    }

    public function getPassword(): string
    {
        return $this->password;
    }

    public function setPassword(string $password): static
    {
        $this->password = $password;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getLastLoginAt(): ?\DateTimeImmutable
    {
        return $this->lastLoginAt;
    }

    public function setLastLoginAt(?\DateTimeImmutable $lastLoginAt): static
    {
        $this->lastLoginAt = $lastLoginAt;

        return $this;
    }

    /**
     * Never serialize the real password hash in the session.
     */
    public function __serialize(): array
    {
        $data = (array) $this;
        $data["\0".self::class."\0password"] = hash('crc32c', $this->password);

        return $data;
    }

    public function getTermsAcceptedAt(): ?\DateTimeImmutable
    {
        return $this->termsAcceptedAt;
    }

    public function acceptTerms(?\DateTimeImmutable $at = null): static
    {
        $this->termsAcceptedAt = $at ?? new \DateTimeImmutable();

        return $this;
    }

    public function isMarketingOptIn(): bool
    {
        return $this->marketingOptIn;
    }

    public function setMarketingOptIn(bool $marketingOptIn): static
    {
        $this->marketingOptIn = $marketingOptIn;

        return $this;
    }

    public function getSocialId(SocialProvider $provider): ?string
    {
        return match ($provider) {
            SocialProvider::Apple => $this->appleId,
            SocialProvider::Google => $this->googleId,
            SocialProvider::Facebook => $this->facebookId,
        };
    }

    public function setSocialId(SocialProvider $provider, ?string $id): static
    {
        match ($provider) {
            SocialProvider::Apple => $this->appleId = $id,
            SocialProvider::Google => $this->googleId = $id,
            SocialProvider::Facebook => $this->facebookId = $id,
        };

        return $this;
    }

    public function getAvatar(): ?string
    {
        return $this->avatar;
    }

    public function setAvatar(?string $avatar): static
    {
        $this->avatar = $avatar;

        return $this;
    }

    public function getFriendCode(): string
    {
        return $this->friendCode;
    }

    public function setFriendCode(string $friendCode): static
    {
        $this->friendCode = $friendCode;

        return $this;
    }

    public function getTokenBalance(): int
    {
        return $this->tokenBalance;
    }

    /**
     * Only through TokenWallet, which writes the matching transaction.
     */
    public function addTokens(int $amount): void
    {
        $this->tokenBalance += $amount;
    }

    public function getStripeCustomerId(): ?string
    {
        return $this->stripeCustomerId;
    }

    public function setStripeCustomerId(?string $stripeCustomerId): void
    {
        $this->stripeCustomerId = $stripeCustomerId;
    }

    /**
     * Ties the purchases made in the apps to this account: the appAccountToken of StoreKit,
     * the obfuscatedAccountId of Google Play. Not personal data: nothing can be read from it.
     */
    public function getBillingAccountId(): string
    {
        return Uuid::v5(Uuid::fromString(self::BILLING_NAMESPACE), (string) $this->id)->toRfc4122();
    }
}
