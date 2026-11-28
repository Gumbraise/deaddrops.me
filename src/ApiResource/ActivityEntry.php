<?php

namespace App\ApiResource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use App\Enum\DeaddropStatus;
use App\Enum\LogType;
use App\State\Friend\ActivityProvider;

/**
 * What friends wrote in logbooks lately.
 */
#[ApiResource(
    shortName: 'ActivityEntry',
    operations: [
        new GetCollection(
            uriTemplate: '/activity',
            description: 'The latest logbook entries of your friends.',
            paginationEnabled: false,
            security: 'is_granted("ROLE_USER")',
            provider: ActivityProvider::class,
        ),
    ],
)]
final readonly class ActivityEntry
{
    public function __construct(
        #[ApiProperty(identifier: true)]
        public int $id,
        public LogType $type,
        public ?string $comment,
        public ?string $photoUrl,
        public \DateTimeImmutable $visitedOn,
        public \DateTimeImmutable $createdAt,
        public UserSummary $author,
        public int $deaddropId,
        public string $deaddropName,
        public DeaddropStatus $deaddropStatus,
        public ?string $countryCode,
    ) {
    }
}
