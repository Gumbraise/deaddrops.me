<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\ApiResource\PlaceView;
use App\Geo\Place;
use App\Geo\PlaceSearch;

/**
 * @implements ProviderInterface<PlaceView>
 */
final readonly class PlaceProvider implements ProviderInterface
{
    public function __construct(private PlaceSearch $placeSearch)
    {
    }

    /**
     * @return list<PlaceView>
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        $query = $operation->getParameters()?->get('q')?->getValue();
        $language = $operation->getParameters()?->get('language')?->getValue();

        return array_map(
            static fn (Place $place): PlaceView => new PlaceView(
                $place->id,
                $place->name,
                $place->latitude,
                $place->longitude,
                $place->region,
                $place->country,
                $place->countryCode,
                $place->zoom,
            ),
            $this->placeSearch->search(\is_string($query) ? $query : '', \is_string($language) ? $language : 'en'),
        );
    }
}
