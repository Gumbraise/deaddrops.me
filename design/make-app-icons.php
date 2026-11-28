<?php
// Builds the web app icons from the Icon Composer export (1024 px, rounded, transparent corners).
$source = imagecreatefrompng($argv[1] ?? __DIR__.'/ios-1024.png');

function resized(GdImage $source, int $size, bool $flatten): GdImage
{
    $target = imagecreatetruecolor($size, $size);
    if ($flatten) {
        // Opaque white square: iOS and Android masks apply their own shape.
        imagefill($target, 0, 0, imagecolorallocate($target, 255, 255, 255));
        imagealphablending($target, true);
    } else {
        imagealphablending($target, false);
        imagesavealpha($target, true);
        imagefill($target, 0, 0, imagecolorallocatealpha($target, 0, 0, 0, 127));
    }
    imagecopyresampled($target, $source, 0, 0, 0, 0, $size, $size, imagesx($source), imagesy($source));

    return $target;
}

$out = '/app/public';
imagepng(resized($source, 180, true), $out.'/apple-touch-icon.png', 9);
imagepng(resized($source, 192, false), $out.'/icons/icon-192.png', 9);
imagepng(resized($source, 512, false), $out.'/icons/icon-512.png', 9);
imagepng(resized($source, 512, true), $out.'/icons/icon-maskable-512.png', 9);
echo "done\n";
