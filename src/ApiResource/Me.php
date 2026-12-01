<?php

namespace App\ApiResource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use App\Profile\AvatarInput;
use App\Profile\MeInput;
use App\State\MeProvider;
use App\State\Profile\DeleteAccountProcessor;
use App\State\Profile\RemoveAvatarProcessor;
use App\State\Profile\UpdateMeProcessor;
use App\State\Profile\UploadAvatarProcessor;

/**
 * The logged-in user.
 */
#[ApiResource(
    shortName: 'Me',
    operations: [
        new Get(
            uriTemplate: '/me',
            security: 'is_granted("ROLE_USER")',
            provider: MeProvider::class,
        ),
        new Patch(
            uriTemplate: '/me',
            description: 'Changes the settings of the account.',
            security: 'is_granted("ROLE_USER")',
            input: MeInput::class,
            read: false,
            processor: UpdateMeProcessor::class,
        ),
        new Delete(
            uriTemplate: '/me',
            description: 'Deletes the account. Drops and logbook entries stay, without the username.',
            security: 'is_granted("ROLE_USER")',
            read: false,
            processor: DeleteAccountProcessor::class,
        ),
        new Post(
            uriTemplate: '/me/avatar',
            status: 200,
            description: 'Sets the profile photo (multipart/form-data, field "file"). It is cropped to a square.',
            inputFormats: ['multipart' => ['multipart/form-data']],
            security: 'is_granted("ROLE_USER")',
            input: AvatarInput::class,
            read: false,
            processor: UploadAvatarProcessor::class,
        ),
        new Delete(
            uriTemplate: '/me/avatar',
            status: 200,
            description: 'Removes the profile photo.',
            security: 'is_granted("ROLE_USER")',
            output: Me::class,
            read: false,
            processor: RemoveAvatarProcessor::class,
        ),
    ],
)]
final readonly class Me
{
    /**
     * @param array<string, int> $deaddropCounts
     */
    public function __construct(
        #[ApiProperty(identifier: true)]
        public int $id,
        public string $username,
        public string $email,
        public \DateTimeImmutable $createdAt,
        #[ApiProperty(description: 'Whether the user wants news, tips and offers, by email and by notification.')]
        public bool $marketingOptIn,
        public ?string $avatarUrl = null,
        #[ApiProperty(description: 'Give it to friends, as text or QR code ("deaddrops://friend/<code>").')]
        public string $friendCode = '',
        #[ApiProperty(description: 'Drops the user added, per state: draft, published, unpublished.')]
        public array $deaddropCounts = [],
        #[ApiProperty(description: 'Number of drops the user found.')]
        public int $foundCount = 0,
        #[ApiProperty(description: 'Tokens to unlock paid drops.')]
        public int $tokenBalance = 0,
        #[ApiProperty(description: 'Whether the user has an active subscription: they can sell their drops for tokens.')]
        public bool $subscribed = false,
        #[ApiProperty(description: 'End of the current period of the subscription.')]
        public ?\DateTimeImmutable $subscriptionExpiresAt = null,
        #[ApiProperty(description: 'False when the subscription was cancelled and ends at subscriptionExpiresAt.')]
        public bool $subscriptionRenews = false,
        #[ApiProperty(description: 'Where the subscription is paid: apple, google or web. Manage it there. Null when it was offered.')]
        public ?string $subscriptionStore = null,
        #[ApiProperty(description: 'The app user ID to give to the RevenueCat SDK.')]
        public string $billingId = '',
    ) {
    }
}
