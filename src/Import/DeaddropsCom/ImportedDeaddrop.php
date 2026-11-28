<?php

namespace App\Import\DeaddropsCom;

use App\Enum\DeaddropStatus;
use App\Enum\DropType;
use App\Enum\ImageKind;

/**
 * A drop as read from a deaddrops.com page.
 */
final readonly class ImportedDeaddrop
{
    /**
     * @param array<value-of<ImageKind>, string> $imageUrls absolute picture URLs, by kind
     */
    public function __construct(
        public int $externalId,
        public string $name,
        public DropType $type,
        public ?int $sizeMb,
        public ?\DateTimeImmutable $createdAt,
        public ?string $address,
        public ?string $countryCode,
        public float $latitude,
        public float $longitude,
        public ?DeaddropStatus $status,
        public ?\DateTimeImmutable $statusUpdatedAt,
        public ?string $about,
        public array $imageUrls,
    ) {
    }
}
