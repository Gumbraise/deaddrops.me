<?php

namespace App\Tests\Unit;

use App\Geo\BoundingBox;
use PHPUnit\Framework\TestCase;

final class BoundingBoxTest extends TestCase
{
    public function testParsesABox(): void
    {
        $box = BoundingBox::fromString('2.25,48.81,2.42,48.9');

        self::assertSame([2.25, 48.81, 2.42, 48.9], [$box->west, $box->south, $box->east, $box->north]);
        self::assertFalse($box->crossesAntimeridian());
    }

    public function testWrapsLongitudesAndDetectsTheAntimeridian(): void
    {
        $box = BoundingBox::fromString('170,-10,190,10');

        self::assertSame(170.0, $box->west);
        self::assertSame(-170.0, $box->east);
        self::assertTrue($box->crossesAntimeridian());
    }

    public function testAWorldWideBoxCoversEverything(): void
    {
        $box = BoundingBox::fromString('-400,-95,400,95');

        self::assertSame([-180.0, -90.0, 180.0, 90.0], [$box->west, $box->south, $box->east, $box->north]);
    }

    public function testRejectsGarbage(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        BoundingBox::fromString('1,2,three,4');
    }
}
