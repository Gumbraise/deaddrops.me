<?php

namespace App\ApiResource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\QueryParameter;
use App\Enum\DeaddropState;
use App\Enum\DeaddropStatus;
use App\Enum\DropType;
use App\Enum\LogType;
use App\State\Deaddrop\DeaddropSummaryProvider;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * A drop in a list: the map's list view, search results, profiles.
 */
#[ApiResource(
    shortName: 'DeaddropSummary',
    operations: [
        new GetCollection(
            uriTemplate: '/deaddrops/in-view',
            name: 'deaddrop_summary_in_view',
            description: 'Published drops inside a bounding box, for the list view of the map. At most 200.',
            paginationEnabled: false,
            provider: DeaddropSummaryProvider::class,
            parameters: [
                'bbox' => new QueryParameter(
                    schema: ['type' => 'string', 'example' => '2.25,48.81,2.42,48.90'],
                    description: 'Bounding box as "west,south,east,north" in degrees.',
                    required: true,
                    constraints: [new Assert\NotBlank(), new Assert\Regex(pattern: '/^-?\d+(\.\d+)?(,-?\d+(\.\d+)?){3}$/', message: 'Expected "west,south,east,north".')],
                ),
            ],
        ),
        new GetCollection(
            uriTemplate: '/deaddrops/search',
            name: 'deaddrop_summary_search',
            description: 'Published drops whose name contains the query.',
            paginationEnabled: false,
            provider: DeaddropSummaryProvider::class,
            parameters: [
                'q' => new QueryParameter(
                    schema: ['type' => 'string', 'example' => 'bridge'],
                    required: true,
                    constraints: [new Assert\NotBlank(), new Assert\Length(min: 2, max: 100)],
                ),
            ],
        ),
        new GetCollection(
            uriTemplate: '/me/deaddrops',
            name: 'deaddrop_summary_mine',
            description: 'The drops the user added, in one state.',
            paginationEnabled: false,
            security: 'is_granted("ROLE_USER")',
            provider: DeaddropSummaryProvider::class,
            parameters: [
                'state' => new QueryParameter(
                    schema: ['type' => 'string', 'enum' => ['draft', 'published', 'unpublished']],
                    required: true,
                    constraints: [new Assert\Choice(choices: ['draft', 'published', 'unpublished'])],
                ),
            ],
        ),
        new GetCollection(
            uriTemplate: '/me/logbook',
            name: 'deaddrop_summary_logged',
            description: 'The drops the user wrote in the logbook of, with their latest entry.',
            paginationEnabled: false,
            security: 'is_granted("ROLE_USER")',
            provider: DeaddropSummaryProvider::class,
        ),
    ],
)]
final class DeaddropSummary
{
    #[ApiProperty(identifier: true)]
    public int $id;
    public string $name;
    public DropType $type;
    public DeaddropStatus $status;
    public DeaddropState $state;
    public ?string $countryCode = null;
    public float $latitude;
    public float $longitude;
    #[ApiProperty(description: 'False when the position was rounded to about 1 km (anonymous visitors, paid drops not unlocked).')]
    public bool $precise = false;
    #[ApiProperty(description: 'Paid drop: what it costs to unlock, in tokens. Null for a free drop.')]
    public ?int $tokenPrice = null;
    #[ApiProperty(description: 'A paid drop the visitor has not unlocked.')]
    public bool $locked = false;
    #[ApiProperty(description: 'Members only. The first picture of the drop.')]
    public ?string $coverUrl = null;
    public \DateTimeImmutable $createdAt;
    #[ApiProperty(description: 'In /me/logbook: what the user wrote last on this drop.')]
    public ?LogType $lastLogType = null;
    #[ApiProperty(description: 'In /me/logbook: the day of that visit.')]
    public ?\DateTimeImmutable $lastLogVisitedOn = null;
}
