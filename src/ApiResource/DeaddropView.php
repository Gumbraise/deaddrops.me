<?php

namespace App\ApiResource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use App\Billing\DeaddropPriceInput;
use App\Deaddrop\DeaddropStateInput;
use App\Deaddrop\NewDeaddrop;
use App\Enum\DeaddropState;
use App\Enum\DeaddropStatus;
use App\Enum\DropType;
use App\Security\DeaddropVoter;
use App\State\Billing\SetDeaddropPriceProcessor;
use App\State\Billing\UnlockDeaddropProcessor;
use App\State\ChangeDeaddropStateProcessor;
use App\State\CreateDeaddropProcessor;
use App\State\DeaddropList\OfflineListProvider;
use App\State\DeaddropProvider;

/**
 * A drop. Fields marked "members only" are omitted for anonymous visitors.
 */
#[ApiResource(
    shortName: 'Deaddrop',
    operations: [
        new GetCollection(
            uriTemplate: '/lists/{id}/offline',
            name: 'deaddrop_list_offline',
            description: 'Premium. Every drop of a list with its details and pictures, for the app to keep them offline.',
            paginationEnabled: false,
            security: 'is_granted("PREMIUM")',
            provider: OfflineListProvider::class,
            uriVariables: ['id'],
        ),
        new Get(
            uriTemplate: '/deaddrops/{id}',
            requirements: ['id' => '\d+'],
            provider: DeaddropProvider::class,
        ),
        new Post(
            uriTemplate: '/deaddrops/{id}/state',
            requirements: ['id' => '\d+'],
            status: 200,
            description: 'Publishes or unpublishes a drop. Owner only.',
            security: 'is_granted("ROLE_USER")',
            input: DeaddropStateInput::class,
            read: false,
            processor: ChangeDeaddropStateProcessor::class,
        ),
        new Post(
            uriTemplate: '/deaddrops/{id}/price',
            requirements: ['id' => '\d+'],
            status: 200,
            description: 'Sets the price of a drop in tokens, or makes it free with null. Selling needs a subscription. Owner only.',
            security: 'is_granted("ROLE_USER")',
            input: DeaddropPriceInput::class,
            read: false,
            processor: SetDeaddropPriceProcessor::class,
        ),
        new Post(
            uriTemplate: '/deaddrops/{id}/unlock',
            requirements: ['id' => '\d+'],
            status: 200,
            description: 'Unlocks a paid drop with tokens. 402 when the balance is too low.',
            security: 'is_granted("ROLE_USER")',
            input: false,
            read: false,
            deserialize: false,
            processor: UnlockDeaddropProcessor::class,
        ),
        new Post(
            uriTemplate: '/deaddrops',
            description: 'Adds a drop.',
            security: 'is_granted("'.DeaddropVoter::CREATE.'")',
            securityMessage: 'You must be logged in to add a drop.',
            input: NewDeaddrop::class,
            read: false,
            processor: CreateDeaddropProcessor::class,
        ),
    ],
)]
final class DeaddropView
{
    #[ApiProperty(identifier: true)]
    public int $id;
    public string $name;
    public DropType $type;
    public ?int $sizeMb = null;
    public DeaddropStatus $status;
    #[ApiProperty(description: 'Only published drops are shown on the map; drafts and unpublished drops only to their owner.')]
    public DeaddropState $state = DeaddropState::Published;
    public ?\DateTimeImmutable $statusUpdatedAt = null;
    public ?string $countryCode = null;
    #[ApiProperty(description: 'The English name of the country.')]
    public ?string $countryName = null;
    public ?string $author = null;
    public \DateTimeImmutable $createdAt;
    public float $latitude;
    public float $longitude;

    #[ApiProperty(description: 'False when the position was rounded to about 1 km (anonymous visitors, paid drops not unlocked).')]
    public bool $precise = false;
    #[ApiProperty(description: 'Paid drop: what it costs to unlock, in tokens. Null for a free drop.')]
    public ?int $tokenPrice = null;
    #[ApiProperty(description: 'A paid drop the visitor has not unlocked: only its name and approximate area are shown.')]
    public bool $locked = false;

    #[ApiProperty(description: 'Members only.')]
    public ?string $address = null;

    #[ApiProperty(description: 'Members only.')]
    public ?string $about = null;

    /** @var list<array{kind: string, url: string}>|null */
    #[ApiProperty(description: 'Members only. Pictures of the drop.')]
    public ?array $images = null;

    #[ApiProperty(description: 'Members only. Number of status reports.')]
    public ?int $reportCount = null;
}
