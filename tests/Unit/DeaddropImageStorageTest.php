<?php

namespace App\Tests\Unit;

use App\Storage\DeaddropImageStorage;
use App\Storage\InvalidImageException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

final class DeaddropImageStorageTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir().'/deaddrops-storage-'.bin2hex(random_bytes(4));
    }

    protected function tearDown(): void
    {
        (new Filesystem())->remove($this->directory);
    }

    public function testReencodesImagesAsWebp(): void
    {
        $image = imagecreatetruecolor(3000, 1500);
        ob_start();
        imagejpeg($image);
        $jpeg = (string) ob_get_clean();

        $storage = new DeaddropImageStorage($this->directory);
        $filename = $storage->store($jpeg);

        self::assertMatchesRegularExpression('/^[a-f0-9]{32}\.webp$/', $filename);
        $size = getimagesize($storage->path($filename));
        self::assertNotFalse($size);
        self::assertSame([1600, 800, 'image/webp'], [$size[0], $size[1], $size['mime']]);
    }

    public function testRejectsNonImages(): void
    {
        $this->expectException(InvalidImageException::class);
        (new DeaddropImageStorage($this->directory))->store('<?php echo "hi";');
    }

    public function testRefusesPathTraversal(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new DeaddropImageStorage($this->directory))->path('../../etc/passwd');
    }
}
