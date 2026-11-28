<?php

namespace App\Geo;

use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface as HttpExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Finds cities with the Open-Meteo geocoding API (GeoNames data, free, no key).
 * Called by our server only, so the visitors' IP addresses are never sent; results are cached for a week.
 */
final readonly class PlaceSearch
{
    public const int MAX_RESULTS = 8;

    public function __construct(
        #[Target('open_meteo_geocoding.client')]
        private HttpClientInterface $openMeteoGeocodingClient,
        #[Target('places.cache')]
        private CacheInterface $cache,
        private LoggerInterface $logger,
    ) {
    }

    /**
     * @return list<Place>
     *
     * @throws PlaceSearchUnavailableException
     */
    public function search(string $query, string $language = 'en'): array
    {
        $query = trim(preg_replace('/\s+/u', ' ', $query) ?? '');
        if (mb_strlen($query) < 2) {
            return [];
        }

        $key = 'places_'.hash('xxh128', $language.'|'.mb_strtolower($query));

        return $this->cache->get($key, function (ItemInterface $item) use ($query, $language): array {
            try {
                $data = $this->openMeteoGeocodingClient->request('GET', 'search', ['query' => [
                    'name' => $query,
                    'count' => self::MAX_RESULTS,
                    'language' => $language,
                    'format' => 'json',
                ]])->toArray();
            } catch (HttpExceptionInterface $e) {
                $this->logger->warning('Place search failed: {message}', ['message' => $e->getMessage()]);

                // Not cached: the next search tries again.
                throw new PlaceSearchUnavailableException(previous: $e);
            }

            return array_values(array_map(self::toPlace(...), array_filter(
                \is_array($data['results'] ?? null) ? $data['results'] : [],
                static fn (mixed $row): bool => \is_array($row) && isset($row['id'], $row['name'], $row['latitude'], $row['longitude']),
            )));
        });
    }

    /**
     * @param array<string, mixed> $row
     */
    private static function toPlace(array $row): Place
    {
        return new Place(
            id: (int) $row['id'],
            name: (string) $row['name'],
            latitude: (float) $row['latitude'],
            longitude: (float) $row['longitude'],
            region: isset($row['admin1']) ? (string) $row['admin1'] : null,
            country: isset($row['country']) ? (string) $row['country'] : null,
            countryCode: isset($row['country_code']) ? strtoupper((string) $row['country_code']) : null,
            zoom: self::zoomFor((string) ($row['feature_code'] ?? ''), (int) ($row['population'] ?? 0)),
        );
    }

    /**
     * GeoNames feature codes: PCL* countries, ADM* administrative areas, PPL* populated places.
     */
    private static function zoomFor(string $featureCode, int $population): int
    {
        return match (true) {
            str_starts_with($featureCode, 'PCL') => 5,
            'ADM1' === $featureCode => 7,
            str_starts_with($featureCode, 'ADM') => 9,
            'PPLC' === $featureCode, $population >= 1_000_000 => 11,
            $population >= 100_000 => 12,
            default => 13,
        };
    }
}
