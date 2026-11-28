<?php
// Draws the pictogram (assets/icons/deaddrops.svg) as a transparent PNG for the emails (SVG is not shown by Gmail/Outlook).
// Path: M12 12h16v8H12z M12 44h16v8H12z M12 24h20v-4h16q4 0 4 4v16q0 4-4 4H32v-4H12z M40 24h8v4h-8z M40 36h8v4h-8z
$scale = 16;            // supersampling: 1 SVG unit = 16 px, then downscaled
$from = 8; $size = 48;  // crop the 64x64 viewBox to 8..56 (like the favicon)
$out = 96;

$big = imagecreatetruecolor($size * $scale, $size * $scale);
imagealphablending($big, false);
imagesavealpha($big, true);
$clear = imagecolorallocatealpha($big, 0, 0, 0, 127);
$ink = imagecolorallocatealpha($big, 0x17, 0x17, 0x17, 0);
imagefill($big, 0, 0, $clear);

$rect = static function (float $x1, float $y1, float $x2, float $y2, int $color) use ($big, $scale, $from): void {
    imagefilledrectangle($big, (int) (($x1 - $from) * $scale), (int) (($y1 - $from) * $scale), (int) (($x2 - $from) * $scale) - 1, (int) (($y2 - $from) * $scale) - 1, $color);
};
$circle = static function (float $cx, float $cy, float $r, int $color) use ($big, $scale, $from): void {
    imagefilledellipse($big, (int) (($cx - $from) * $scale), (int) (($cy - $from) * $scale), (int) (2 * $r * $scale), (int) (2 * $r * $scale), $color);
};

$rect(12, 12, 28, 20, $ink);           // top brick
$rect(12, 44, 28, 52, $ink);           // bottom brick
$rect(12, 24, 32, 40, $ink);           // plug body
$rect(32, 20, 48, 44, $ink);           // plug head
$rect(48, 24, 52, 40, $ink);           // plug head, right side
$circle(48, 24, 4, $ink);              // rounded corners
$circle(48, 40, 4, $ink);
$rect(40, 24, 48, 28, $clear);         // contact holes
$rect(40, 36, 48, 40, $clear);

$small = imagecreatetruecolor($out, $out);
imagealphablending($small, false);
imagesavealpha($small, true);
imagefill($small, 0, 0, imagecolorallocatealpha($small, 0, 0, 0, 127));
imagecopyresampled($small, $big, 0, 0, 0, 0, $out, $out, $size * $scale, $size * $scale);
imagepng($small, '/app/public/icons/email-logo.png', 9);
echo "done\n";
