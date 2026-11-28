<?php

namespace App\ApiResource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use App\Deaddrop\NewDeaddrop;
use App\Deaddrop\DeaddropStateInput;
use App\Enum\DeaddropStatus;
use App\Enum\DeaddropState;
use App\Enum\DropType;
use App\Security\DeaddropVoter;
use App\State\CreateDeaddropProcessor;
use App\State\ChangeDeaddropStateProcessor;
use App\State\DeaddropProvider;

/**
 * A drop. Fields marked "members only" are omitted for anonymous visitors.
 */
#[ApiResource(
    shortName: 'Deaddrop',
    operations: [
        new Get(
            uriTemplate: '/deaddrops/{id}',
            requirements: ['id' => '\d+'],
            provider: DeaddropProvider::class,
        ),
        new Patch(
            uriTemplate: '/deaddrops/{id}/state',
            requirements: ['id' => '\d+'],
            description: 'Publishes or unpublishes a drop. Owner only.',
            security: 'is_granted("ROLE_USER")',
            input: DeaddropStateInput::class,
            read: false,
            processor: ChangeDeaddropStateProcessor::class,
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

    #[ApiProperty(description: 'False when the position was rounded to about 1 km (anonymous visitors).')]
    public bool $precise = false;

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
