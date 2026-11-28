<?php

namespace App\Seo;

/**
 * Content of an Open Graph image.
 */
final readonly class OgCard
{
    public const string WORLD = 'world';
    public const string REGION = 'region';
    public const string RADAR = 'radar';

    /**
     * @param list<array{float, float, string}> $points latitude, longitude and status of the drops drawn in the background
     * @param array{float, float}|null          $focus  for RADAR: the drop at the center
     */
    public function __construct(
        public string $eyebrow,
        public string $title,
        public string $subtitle,
        public string $footer,
        public array $points,
        public string $layout = self::WORLD,
        public ?array $focus = null,
        public ?string $status = null,
    ) {
    }

    public function fingerprint(): string
    {
        return hash('xxh128', serialize([OgImageRenderer::VERSION, $this]));
    }
}
