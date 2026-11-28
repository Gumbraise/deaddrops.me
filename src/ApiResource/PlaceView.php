<?php

namespace App\ApiResource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\QueryParameter;
use App\State\PlaceProvider;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * A city, region or country, to move the map to it.
 */
#[ApiResource(
    shortName: 'Place',
    operations: [
        new GetCollection(
            uriTemplate: '/places',
            description: 'Searches cities, regions and countries by name.',
            paginationEnabled: false,
            provider: PlaceProvider::class,
            parameters: [
                'q' => new QueryParameter(
                    schema: ['type' => 'string', 'minLength' => 2, 'maxLength' => 100, 'example' => 'Lyon'],
                    description: 'Name, or the beginning of it.',
                    required: true,
                    constraints: [new Assert\NotBlank(), new Assert\Length(min: 2, max: 100)],
                ),
                'language' => new QueryParameter(
                    schema: ['type' => 'string', 'pattern' => '^[a-z]{2}$', 'default' => 'en'],
                    description: 'Language of the names (ISO 639-1).',
                    constraints: [new Assert\Regex(pattern: '/^[a-z]{2}$/')],
                ),
            ],
        ),
    ],
)]
final readonly class PlaceView
{
    public function __construct(
        #[ApiProperty(identifier: true)]
        public int $id,
        public string $name,
        public float $latitude,
        public float $longitude,
        public ?string $region,
        public ?string $country,
        public ?string $countryCode,
        #[ApiProperty(description: 'Map zoom level that shows the place well.')]
        public int $zoom,
    ) {
    }
}
