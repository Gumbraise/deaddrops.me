<?php

namespace App\Storage;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;

/**
 * Stores pictures (drops, logbooks, profile photos, messages) outside the public directory;
 * each kind is served by a controller that checks who may see it.
 *
 * Every picture is decoded and re-encoded, which strips EXIF metadata (GPS position, camera serial...)
 * and rejects anything that is not a real image.
 */
final readonly class DeaddropImageStorage
{
    private const int MAX_DIMENSION = 1600;
    private const int QUALITY = 80;
    /** Decoding needs ~5 bytes per pixel: refuse huge pictures instead of exhausting memory. */
    private const int MAX_PIXELS = 25_000_000;

    public function __construct(
        #[Autowire('%app.image_storage_dir%')]
        private string $directory,
        private Filesystem $filesystem = new Filesystem(),
    ) {
    }

    /**
     * @return string the generated file name
     *
     * @throws InvalidImageException
     */
    public function store(string $bytes, bool $square = false, int $maxDimension = self::MAX_DIMENSION): string
    {
        $info = '' === $bytes ? false : @getimagesizefromstring($bytes);
        if (false === $info) {
            throw new InvalidImageException('The file is not a valid image.');
        }
        if ($info[0] * $info[1] > self::MAX_PIXELS) {
            throw new InvalidImageException('The picture is too large.');
        }

        $source = @imagecreatefromstring($bytes);
        if (false === $source) {
            throw new InvalidImageException('The image could not be decoded.');
        }

        $width = imagesx($source);
        $height = imagesy($source);
        $sourceX = $sourceY = 0;
        if ($square) {
            // Centered crop, for profile photos
            $side = min($width, $height);
            $sourceX = intdiv($width - $side, 2);
            $sourceY = intdiv($height - $side, 2);
            $width = $height = $side;
        }
        $ratio = min(1, $maxDimension / max($width, $height));
        $targetWidth = max(1, (int) round($width * $ratio));
        $targetHeight = max(1, (int) round($height * $ratio));

        $target = imagecreatetruecolor($targetWidth, $targetHeight);
        imagecopyresampled($target, $source, 0, 0, $sourceX, $sourceY, $targetWidth, $targetHeight, $width, $height);
        unset($source);

        ob_start();
        imagewebp($target, null, self::QUALITY);
        $encoded = (string) ob_get_clean();
        unset($target);

        $filename = bin2hex(random_bytes(16)).'.webp';
        $this->filesystem->dumpFile($this->path($filename), $encoded);

        return $filename;
    }

    public function path(string $filename): string
    {
        if (!preg_match('/^[a-f0-9]{32}\.webp$/', $filename)) {
            throw new \InvalidArgumentException('Invalid image file name.');
        }

        return $this->directory.'/'.substr($filename, 0, 2).'/'.$filename;
    }

    public function exists(string $filename): bool
    {
        return $this->filesystem->exists($this->path($filename));
    }

    public function remove(string $filename): void
    {
        $this->filesystem->remove($this->path($filename));
    }
}
