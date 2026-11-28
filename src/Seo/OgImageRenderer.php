<?php

namespace App\Seo;

/**
 * Draws the 1200x630 Open Graph images with GD: black background, the drops as dots (world map, a region, or a radar
 * around one drop), the logo, a mono eyebrow, a big title and a subtitle. Everything is drawn at 2x then downscaled.
 *
 * Fonts: Inter and JetBrains Mono (OFL), installed in the Docker image.
 */
final class OgImageRenderer
{
    /** Bump to regenerate every cached image after a design change. */
    public const int VERSION = 2;

    public const int WIDTH = 1200;
    public const int HEIGHT = 630;
    private const int S = 2;

    private const string FONT_TITLE = '/usr/share/fonts/opentype/inter/InterDisplay-Bold.otf';
    private const string FONT_TEXT = '/usr/share/fonts/opentype/inter/Inter-Regular.otf';
    private const string FONT_MONO = '/usr/share/fonts/truetype/jetbrains-mono/JetBrainsMono-Bold.ttf';
    private const string FONT_MONO_REGULAR = '/usr/share/fonts/truetype/jetbrains-mono/JetBrainsMono-Regular.ttf';

    private \GdImage $image;

    public function render(OgCard $card): string
    {
        $this->image = imagecreatetruecolor(self::WIDTH * self::S, self::HEIGHT * self::S);
        imagealphablending($this->image, true);
        imagefill($this->image, 0, 0, $this->color(10, 10, 10));

        $this->dotGrid();
        match ($card->layout) {
            OgCard::RADAR => $this->radar($card),
            OgCard::REGION => $this->region($card->points),
            default => $this->world($card->points),
        };
        $this->shade();
        $this->texts($card);

        $out = imagecreatetruecolor(self::WIDTH, self::HEIGHT);
        imagecopyresampled($out, $this->image, 0, 0, 0, 0, self::WIDTH, self::HEIGHT, self::WIDTH * self::S, self::HEIGHT * self::S);

        ob_start();
        imagepng($out, null, 9);

        return (string) ob_get_clean();
    }

    // --- Background -------------------------------------------------------

    private function dotGrid(): void
    {
        $dot = $this->color(255, 255, 255, 118);
        for ($x = 24; $x < self::WIDTH; $x += 32) {
            for ($y = 24; $y < self::HEIGHT; $y += 32) {
                $this->disc($x, $y, 1.2, $dot);
            }
        }
    }

    /**
     * @param list<array{float, float, string}> $points
     */
    private function world(array $points): void
    {
        foreach ($points as [$lat, $lng, $status]) {
            if ($lat > 78 || $lat < -58) {
                continue;
            }
            $x = ($lng + 180) / 360 * self::WIDTH;
            $y = (78 - $lat) / 136 * self::HEIGHT;
            $this->drop($x, $y, $status, 3.2);
        }
    }

    /**
     * The points fitted in the right part of the image.
     *
     * @param list<array{float, float, string}> $points
     */
    private function region(array $points): void
    {
        if ([] === $points) {
            return;
        }
        // Ignore far-away outliers (overseas territories...) when framing.
        $lats = array_column($points, 0);
        $lngs = array_column($points, 1);
        sort($lats);
        sort($lngs);
        $pick = static fn (array $values, float $q): float => $values[(int) floor((\count($values) - 1) * $q)];
        [$south, $north] = [$pick($lats, 0.08), $pick($lats, 0.92)];
        [$west, $east] = [$pick($lngs, 0.08), $pick($lngs, 0.92)];
        // Some margin around the core of the points
        $padLat = max(0.3, ($north - $south) * 0.25);
        $padLng = max(0.3, ($east - $west) * 0.25);
        [$south, $north, $west, $east] = [$south - $padLat, $north + $padLat, $west - $padLng, $east + $padLng];

        $cos = max(0.2, cos(deg2rad(($south + $north) / 2)));
        $spanX = max(0.5, ($east - $west) * $cos);
        $spanY = max(0.5, $north - $south);
        [$boxX, $boxY, $boxW, $boxH] = [640, 70, 500, 490];
        $scale = min($boxW / $spanX, $boxH / $spanY);
        $offsetX = $boxX + ($boxW - $spanX * $scale) / 2;
        $offsetY = $boxY + ($boxH - $spanY * $scale) / 2;

        foreach ($points as [$lat, $lng, $status]) {
            $x = $offsetX + ($lng - $west) * $cos * $scale;
            $y = $offsetY + ($north - $lat) * $scale;
            if ($x < 560 || $x > self::WIDTH + 10 || $y < -10 || $y > self::HEIGHT + 10) {
                continue;
            }
            $this->drop($x, $y, $status, 5);
        }
    }

    /**
     * Rings around one drop, with the drops nearby (30 km).
     */
    private function radar(OgCard $card): void
    {
        [$cx, $cy, $radius, $km] = [900, 315, 255, 30];
        $ring = $this->color(255, 255, 255, 105);
        imagesetthickness($this->image, self::S);
        foreach ([1, 2, 3] as $i) {
            $r = $radius * $i / 3;
            imageellipse($this->image, $cx * self::S, $cy * self::S, (int) (2 * $r * self::S), (int) (2 * $r * self::S), $ring);
            $this->text(\sprintf('%d km', $km * $i / 3), self::FONT_MONO_REGULAR, 12, $cx + 6, (int) ($cy - $r + 18), $this->color(255, 255, 255, 80));
        }
        imageline($this->image, ($cx - $radius) * self::S, $cy * self::S, ($cx + $radius) * self::S, $cy * self::S, $ring);
        imageline($this->image, $cx * self::S, ($cy - $radius) * self::S, $cx * self::S, ($cy + $radius) * self::S, $ring);

        [$lat0, $lng0] = $card->focus ?? [0.0, 0.0];
        $cos = cos(deg2rad($lat0));
        foreach ($card->points as [$lat, $lng, $status]) {
            $dx = ($lng - $lng0) * 111.32 * $cos;
            $dy = ($lat - $lat0) * 110.57;
            if (($dx ** 2 + $dy ** 2) > $km ** 2 || (abs($dx) < 0.01 && abs($dy) < 0.01)) {
                continue;
            }
            $this->drop($cx + $dx / $km * $radius, $cy - $dy / $km * $radius, $status, 5);
        }

        // The drop itself
        $this->disc($cx, $cy, 26, $this->color(255, 255, 255, 110));
        $this->disc($cx, $cy, 13, $this->color(250, 250, 250));
        $this->disc($cx, $cy, 7, $this->color(10, 10, 10));
    }

    /**
     * Darkens the left side, where the text goes.
     */
    private function shade(): void
    {
        for ($x = 0; $x < 760; ++$x) {
            $alpha = $x < 420 ? 0 : (int) min(127, ($x - 420) / 340 * 127);
            $color = $this->color(10, 10, 10, $alpha);
            imagefilledrectangle($this->image, $x * self::S, 0, ($x + 1) * self::S - 1, self::HEIGHT * self::S, $color);
        }
    }

    private function drop(float $x, float $y, string $status, float $r): void
    {
        match ($status) {
            'working' => $this->disc($x, $y, $r, $this->color(250, 250, 250, 15)),
            'dead' => $this->disc($x, $y, $r * 0.75, $this->color(115, 115, 115, 60)),
            default => $this->ring($x, $y, $r, $this->color(212, 212, 212, 30)),
        };
    }

    // --- Foreground ---------------------------------------------------------

    private function texts(OgCard $card): void
    {
        $white = $this->color(250, 250, 250);
        $muted = $this->color(163, 163, 163);
        $left = 72;

        // Logo
        $this->pictogram($left, 60, 44, $white);
        $this->text('deaddrops', self::FONT_MONO, 26, $left + 56, 92, $white);
        $wordWidth = $this->width('deaddrops', self::FONT_MONO, 26);
        $this->text('.me', self::FONT_MONO, 26, $left + 56 + $wordWidth, 92, $muted);

        // Eyebrow, title (2 lines, 3 at most for long names) and subtitle, centered in the free space
        $maxWidth = OgCard::WORLD === $card->layout ? 600 : 520;
        $size = 64;
        $lines = $this->wrap($card->title, self::FONT_TITLE, $size, $maxWidth);
        while (\count($lines) > 2 && $size > 44) {
            $size -= 4;
            $lines = $this->wrap($card->title, self::FONT_TITLE, $size, $maxWidth);
        }
        $lines = \array_slice($lines, 0, 3);
        $subtitle = \array_slice($this->wrap($card->subtitle, self::FONT_TEXT, 26, $maxWidth), 0, 2);

        $lineHeight = (int) round($size * 1.1);
        $height = 18 + 26 + \count($lines) * $lineHeight + 18 + \count($subtitle) * 38;
        [$top, $bottom] = [140, 512];
        $y = (int) ($top + max(0, ($bottom - $top - $height) / 2)) + 18;

        $this->text(mb_strtoupper($card->eyebrow), self::FONT_MONO, 18, $left, $y, $muted);
        $y += 26 - $lineHeight + (int) round($size * 0.95);
        foreach ($lines as $line) {
            $y += $lineHeight;
            $this->text($line, self::FONT_TITLE, $size, $left - 3, $y, $white);
        }
        $y += 18 - 38 + 30;
        foreach ($subtitle as $line) {
            $y += 38;
            $this->text($line, self::FONT_TEXT, 26, $left, $y, $muted);
        }

        // Footer: status pill and facts
        $x = $left;
        $baseline = self::HEIGHT - 62;
        if (null !== $card->status) {
            $label = ucfirst($card->status);
            $w = $this->width($label, self::FONT_MONO, 18) + 52;
            $this->roundedRect($x, $baseline - 28, $w, 40, 20, $this->color(38, 38, 38));
            match ($card->status) {
                'working' => $this->disc($x + 20, $baseline - 8, 6, $white),
                'dead' => $this->disc($x + 20, $baseline - 8, 5, $muted),
                default => $this->ring($x + 20, $baseline - 8, 6, $white),
            };
            $this->text($label, self::FONT_MONO, 18, $x + 34, $baseline, $white);
            $x += $w + 16;
        }
        $this->text($card->footer, self::FONT_MONO_REGULAR, 18, $x, $baseline, $muted);
    }

    /**
     * The pictogram of the app icon (assets/icons/deaddrops.svg), "size" px for its 64-unit view box.
     */
    private function pictogram(int $x, int $y, int $size, int $color): void
    {
        $u = $size / 64;
        $rect = fn (float $x1, float $y1, float $x2, float $y2, int $c) => imagefilledrectangle(
            $this->image,
            (int) (($x + $x1 * $u) * self::S), (int) (($y + $y1 * $u) * self::S),
            (int) (($x + $x2 * $u) * self::S) - 1, (int) (($y + $y2 * $u) * self::S) - 1,
            $c,
        );
        $bg = $this->color(10, 10, 10);
        $rect(12, 12, 28, 20, $color);
        $rect(12, 44, 28, 52, $color);
        $rect(12, 24, 32, 40, $color);
        $rect(32, 20, 48, 44, $color);
        $rect(48, 24, 52, 40, $color);
        $this->disc($x + 48 * $u, $y + 24 * $u, 4 * $u, $color);
        $this->disc($x + 48 * $u, $y + 40 * $u, 4 * $u, $color);
        $rect(40, 24, 48, 28, $bg);
        $rect(40, 36, 48, 40, $bg);
    }

    // --- Helpers ------------------------------------------------------------

    private function text(string $text, string $font, float $size, int $x, int $y, int $color): void
    {
        imagettftext($this->image, $size * self::S * 0.75, 0, $x * self::S, $y * self::S, $color, $font, $text);
    }

    private function width(string $text, string $font, float $size): int
    {
        $box = imagettfbbox($size * self::S * 0.75, 0, $font, $text);

        return (int) ceil(($box[2] - $box[0]) / self::S);
    }

    /**
     * @return list<string>
     */
    private function wrap(string $text, string $font, float $size, int $maxWidth): array
    {
        $lines = [];
        $line = '';
        foreach (preg_split('/\s+/u', trim($text)) ?: [] as $word) {
            $candidate = '' === $line ? $word : $line.' '.$word;
            if ('' !== $line && $this->width($candidate, $font, $size) > $maxWidth) {
                $lines[] = $line;
                $line = $word;
            } else {
                $line = $candidate;
            }
        }
        if ('' !== $line) {
            $lines[] = $line;
        }

        return $lines;
    }

    private function disc(float $x, float $y, float $r, int $color): void
    {
        $d = (int) round(2 * $r * self::S);
        imagefilledellipse($this->image, (int) round($x * self::S), (int) round($y * self::S), $d, $d, $color);
    }

    private function ring(float $x, float $y, float $r, int $color): void
    {
        imagesetthickness($this->image, (int) max(2, round($r * 0.45 * self::S)));
        $d = (int) round(2 * $r * self::S);
        imageellipse($this->image, (int) round($x * self::S), (int) round($y * self::S), $d, $d, $color);
        imagesetthickness($this->image, self::S);
    }

    private function roundedRect(int $x, int $y, int $w, int $h, int $r, int $color): void
    {
        imagefilledrectangle($this->image, ($x + $r) * self::S, $y * self::S, ($x + $w - $r) * self::S, ($y + $h) * self::S, $color);
        imagefilledrectangle($this->image, $x * self::S, ($y + $r) * self::S, ($x + $r) * self::S - 1, ($y + $h - $r) * self::S, $color);
        imagefilledrectangle($this->image, ($x + $w - $r) * self::S + 1, ($y + $r) * self::S, ($x + $w) * self::S, ($y + $h - $r) * self::S, $color);
        $this->disc($x + $r, $y + $r, $r, $color);
        $this->disc($x + $w - $r, $y + $r, $r, $color);
        $this->disc($x + $r, $y + $h - $r, $r, $color);
        $this->disc($x + $w - $r, $y + $h - $r, $r, $color);
    }

    private function color(int $r, int $g, int $b, int $alpha = 0): int
    {
        return (int) imagecolorallocatealpha($this->image, $r, $g, $b, $alpha);
    }
}
