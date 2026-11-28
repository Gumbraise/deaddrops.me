<?php

namespace App\Tests\Functional;

use App\Geo\BoundingBox;
use App\Map\MapMarker;
use App\Map\MarkerFinder;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class MarkerFinderTest extends KernelTestCase
{
    use FixturesTrait;

    public function testCachedClustersAreRefreshedWhenADropChanges(): void
    {
        self::bootKernel();
        $finder = static::getContainer()->get(MarkerFinder::class);
        $world = BoundingBox::fromString('-180,-85,180,85');

        $this->createDeaddrop(48.8566, 2.3522, 'Paris 1');
        self::assertSame(1, $this->total($finder->find($world, 3)));

        // Cached now: a new drop must invalidate it.
        $this->createDeaddrop(48.8606, 2.3376, 'Paris 2');
        self::assertSame(2, $this->total($finder->find($world, 3)));

        // So must a removed one.
        $drop = $this->createDeaddrop(45.7640, 4.8357, 'Lyon');
        self::assertSame(3, $this->total($finder->find($world, 3)));
        $this->em()->remove($drop);
        $this->em()->flush();
        self::assertSame(2, $this->total($finder->find($world, 3)));
    }

    public function testTheCellSizeHalvesAtEachZoomLevel(): void
    {
        self::assertEqualsWithDelta(112.5, MarkerFinder::cellSize(0), 0.001);
        self::assertEqualsWithDelta(MarkerFinder::cellSize(5) / 2, MarkerFinder::cellSize(6), 0.000001);
    }

    /**
     * @param list<MapMarker> $markers
     */
    private function total(array $markers): int
    {
        return array_sum(array_map(static fn (MapMarker $marker): int => $marker->count, $markers));
    }
}
