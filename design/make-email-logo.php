<?php
// The full deaddrops.me logo as a PNG for the emails (Gmail/Outlook don't show SVG): same geometry as
// assets/images/brand/deaddrops-logo-light.svg (viewBox 12 12 266 40), drawn 4x then downscaled.
//   docker compose exec php php design/make-email-logo.php
$font = '/usr/share/fonts/truetype/jetbrains-mono/JetBrainsMono-Bold.ttf';
$display = 32;                     // displayed height in the emails (px)
$out = 3;                          // pixel density of the file
$ss = 4;                           // supersampling
$unit = $display * $out * $ss / 40; // px per logo unit (the logo is 40 units high)
[$left, $top, $width, $height] = [12, 12, 266, 40];

$big = imagecreatetruecolor((int) round($width * $unit), (int) round($height * $unit));
imagealphablending($big, false);
imagesavealpha($big, true);
$clear = imagecolorallocatealpha($big, 0, 0, 0, 127);
imagefill($big, 0, 0, $clear);
imagealphablending($big, true);
$ink = imagecolorallocate($big, 0x17, 0x17, 0x17);
$muted = imagecolorallocate($big, 0x73, 0x73, 0x73);

$px = static fn (float $v, float $origin): int => (int) round(($v - $origin) * $unit);
$rect = static function (float $x1, float $y1, float $x2, float $y2, int $color) use ($big, $px, $left, $top): void {
    imagefilledrectangle($big, $px($x1, $left), $px($y1, $top), $px($x2, $left) - 1, $px($y2, $top) - 1, $color);
};
$disc = static function (float $cx, float $cy, float $r, int $color) use ($big, $px, $left, $top, $unit): void {
    imagefilledellipse($big, $px($cx, $left), $px($cy, $top), (int) round(2 * $r * $unit), (int) round(2 * $r * $unit), $color);
};

// Pictogram (M12 12h16v8H12z M12 44h16v8H12z M12 24h20v-4h16q4 0 4 4v16q0 4-4 4H32v-4H12z + 2 holes)
$rect(12, 12, 28, 20, $ink);
$rect(12, 44, 28, 52, $ink);
$rect(12, 24, 32, 40, $ink);
$rect(32, 20, 48, 44, $ink);
$rect(48, 24, 52, 40, $ink);
$disc(48, 24, 4, $ink);
$disc(48, 40, 4, $ink);
imagealphablending($big, false);
$rect(40, 24, 48, 28, $clear);
$rect(40, 36, 48, 40, $clear);
imagealphablending($big, true);

// Wordmark: 30 units, baseline 41.5, starts at 66, advance 18 units - 0.5 tracking (JetBrains Mono is 600/1000 em)
$size = 30 * $unit * 0.75; // GD sizes are in points (96 dpi)
$x = 66.0;
foreach (str_split('deaddrops.me') as $i => $char) {
    imagettftext($big, $size, 0, $px($x, $left), $px(41.5, $top), $i < 9 ? $ink : $muted, $font, $char);
    $x += 18 - 0.5;
}

$w = (int) round($width * $display * $out / 40);
$h = $display * $out;
$small = imagecreatetruecolor($w, $h);
imagealphablending($small, false);
imagesavealpha($small, true);
imagefill($small, 0, 0, imagecolorallocatealpha($small, 0, 0, 0, 127));
imagecopyresampled($small, $big, 0, 0, 0, 0, $w, $h, imagesx($big), imagesy($big));
imagepng($small, __DIR__.'/../public/icons/email-logo.png', 9);
printf("%dx%d, shown at %dx%d\n", $w, $h, (int) round($w / $out), $display);
