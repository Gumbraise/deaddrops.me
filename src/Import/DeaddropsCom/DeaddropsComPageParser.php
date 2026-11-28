<?php

namespace App\Import\DeaddropsCom;

use App\Enum\DeaddropStatus;
use App\Enum\DropType;
use App\Enum\ImageKind;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Reads the "?page=view&id=X" pages of the deaddrops.com database.
 */
final class DeaddropsComPageParser
{
    public const string BASE_URL = 'https://deaddrops.com/db/';

    public function parse(string $html): ?ImportedDeaddrop
    {
        $crawler = new Crawler($html, self::BASE_URL);
        $fields = $this->readInformationTable($crawler);

        $id = $fields['id'] ?? null;
        if (null === $id || !ctype_digit($id)) {
            return null;
        }

        $coordinates = $this->readCoordinates($crawler, $fields['coordinates'] ?? '');
        if (null === $coordinates) {
            return null;
        }

        [$address, $countryCode] = $this->splitAddress($fields['address'] ?? '');
        [$status, $statusUpdatedAt] = $this->readStatus($crawler);

        return new ImportedDeaddrop(
            externalId: (int) $id,
            name: mb_substr($this->clean($fields['name'] ?? '') ?: 'Dead drop #'.$id, 0, 120),
            type: DropType::fromDeaddropsComLabel($fields['drop-type'] ?? ''),
            sizeMb: self::parseSizeInMegabytes($fields['size'] ?? ''),
            createdAt: $this->parseDate($fields['date created'] ?? '', 'Y-m-d'),
            address: $address,
            countryCode: $countryCode,
            latitude: $coordinates[0],
            longitude: $coordinates[1],
            status: $status,
            statusUpdatedAt: $statusUpdatedAt,
            about: $this->readAbout($crawler),
            imageUrls: $this->readImages($crawler),
        );
    }

    /**
     * Highest drop id linked from a listing page (the home page lists the newest drops).
     */
    public function findHighestId(string $html): ?int
    {
        preg_match_all('/[?&]page=view&(?:amp;)?id=(\d+)/', $html, $matches);

        return [] === $matches[1] ? null : max(array_map('intval', $matches[1]));
    }

    public static function parseSizeInMegabytes(string $size): ?int
    {
        if (!preg_match('/(\d+(?:[.,]\d+)?)\s*([kmgt])?i?b?/i', $size, $m)) {
            return null;
        }

        $value = (float) str_replace(',', '.', $m[1]);
        $factor = match (strtolower($m[2] ?? 'm')) {
            'k' => 1 / 1024,
            'g' => 1024,
            't' => 1024 * 1024,
            default => 1,
        };

        $megabytes = (int) round($value * $factor);

        return $megabytes > 0 && $megabytes < \PHP_INT_MAX ? $megabytes : null;
    }

    /**
     * @return array<string, string> lower-cased labels ("id", "name", "drop-type"...) to raw values
     */
    private function readInformationTable(Crawler $crawler): array
    {
        $fields = [];
        $crawler->filter('tr')->each(function (Crawler $row) use (&$fields): void {
            $cells = $row->filter('td');
            if (2 !== $cells->count() || 0 === $cells->eq(0)->filter('b')->count()) {
                return;
            }
            $label = mb_strtolower(rtrim(trim($cells->eq(0)->text('')), ':'));
            if ('' !== $label && !isset($fields[$label])) {
                $fields[$label] = trim($cells->eq(1)->text(''));
            }
        });

        return $fields;
    }

    /**
     * @return array{float, float}|null
     */
    private function readCoordinates(Crawler $crawler, string $text): ?array
    {
        // The OpenStreetMap link carries signed decimal coordinates.
        $link = $crawler->filter('a#coord_link');
        if ($link->count() > 0) {
            parse_str((string) parse_url((string) $link->attr('href'), \PHP_URL_QUERY), $query);
            if (isset($query['mlat'], $query['mlon']) && is_numeric($query['mlat']) && is_numeric($query['mlon'])) {
                return $this->validCoordinates((float) $query['mlat'], (float) $query['mlon']);
            }
        }

        // Fallback on the "40.60970 N  75.56720 W" text.
        if (preg_match('/(\d+(?:\.\d+)?)\s*([NS])\s+(\d+(?:\.\d+)?)\s*([EW])/i', $text, $m)) {
            $lat = (float) $m[1] * ('S' === strtoupper($m[2]) ? -1 : 1);
            $lng = (float) $m[3] * ('W' === strtoupper($m[4]) ? -1 : 1);

            return $this->validCoordinates($lat, $lng);
        }

        return null;
    }

    /**
     * @return array{float, float}|null
     */
    private function validCoordinates(float $lat, float $lng): ?array
    {
        if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180 || (0.0 === $lat && 0.0 === $lng)) {
            return null;
        }

        return [$lat, $lng];
    }

    /**
     * "1567 Hausman Rd, Allentown PA, US" → ["1567 Hausman Rd, Allentown PA", "US"].
     *
     * @return array{?string, ?string}
     */
    private function splitAddress(string $raw): array
    {
        $parts = array_values(array_filter(array_map('trim', explode(',', $raw)), static fn (string $p): bool => '' !== $p));
        if ([] === $parts) {
            return [null, null];
        }

        $country = null;
        if (preg_match('/^[A-Z]{2}$/', end($parts))) {
            $country = array_pop($parts);
        }

        $address = implode(', ', $parts);

        return ['' === $address ? null : mb_substr($address, 0, 255), $country];
    }

    /**
     * @return array{?DeaddropStatus, ?\DateTimeImmutable}
     */
    private function readStatus(Crawler $crawler): array
    {
        $cell = $crawler->filter('td')->reduce(static fn (Crawler $td): bool => str_starts_with(trim($td->text('')), 'Status was set to'));
        if (0 === $cell->count()) {
            return [null, null];
        }

        $em = $cell->first()->filter('em');
        $status = $em->count() > 0 ? DeaddropStatus::fromDeaddropsComLabel($em->text('')) : null;
        $date = null;
        if (preg_match('/\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}/', $cell->first()->text(''), $m)) {
            $date = $this->parseDate($m[0], 'Y-m-d H:i:s');
        }

        return [$status, $date];
    }

    private function readAbout(Crawler $crawler): ?string
    {
        $about = null;
        $crawler->filter('td.td_menu')->each(function (Crawler $menu) use (&$about): void {
            if (null !== $about || 'About' !== trim($menu->text(''))) {
                return;
            }
            $row = $menu->closest('tr');
            $next = $row?->nextAll()->filter('td');
            if (null !== $next && $next->count() > 0) {
                $about = $this->clean($next->first()->text(''));
            }
        });

        return '' === $about ? null : $about;
    }

    /**
     * @return array<value-of<ImageKind>, string>
     */
    private function readImages(Crawler $crawler): array
    {
        $images = [];
        $crawler->filter('.picture-card')->each(function (Crawler $card) use (&$images): void {
            $label = $card->filter('.picture-label');
            $link = $card->filter('a[href]');
            if (0 === $label->count() || 0 === $link->count()) {
                return;
            }
            $kind = ImageKind::fromDeaddropsComLabel($label->text(''));
            $url = $link->link()->getUri();
            if (null === $kind || !str_starts_with($url, self::BASE_URL) || !preg_match('/\.(jpe?g|png|gif|webp)$/i', (string) parse_url($url, \PHP_URL_PATH))) {
                return;
            }
            $images[$kind->value] = $url;
        });

        return $images;
    }

    private function parseDate(string $value, string $format): ?\DateTimeImmutable
    {
        $date = \DateTimeImmutable::createFromFormat('!'.$format, trim($value), new \DateTimeZone('UTC'));

        return false === $date ? null : $date;
    }

    private function clean(string $text): string
    {
        return trim(preg_replace('/\s+/u', ' ', html_entity_decode($text, \ENT_QUOTES | \ENT_HTML5)) ?? '');
    }
}
