<?php

namespace App\Tests\Unit;

use App\Enum\DeaddropStatus;
use App\Enum\DropType;
use App\Import\DeaddropsCom\DeaddropsComPageParser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DeaddropsComPageParserTest extends TestCase
{
    public function testParsesADropPage(): void
    {
        $drop = (new DeaddropsComPageParser())->parse((string) file_get_contents(__DIR__.'/../Fixtures/deaddrops_com_view.html'));

        self::assertNotNull($drop);
        self::assertSame(4242, $drop->externalId);
        self::assertSame('Under the bridge', $drop->name);
        self::assertSame(DropType::Usb, $drop->type);
        self::assertSame(16384, $drop->sizeMb);
        self::assertSame('2024-05-01', $drop->createdAt?->format('Y-m-d'));
        self::assertSame('1 Example Street, Lyon Rhone', $drop->address);
        self::assertSame('FR', $drop->countryCode);
        self::assertSame(45.764, $drop->latitude);
        self::assertSame(-4.8357, $drop->longitude);
        self::assertSame(DeaddropStatus::Unconfirmed, $drop->status);
        self::assertSame('2025-02-03 10:20:30', $drop->statusUpdatedAt?->format('Y-m-d H:i:s'));
        self::assertSame('Behind the third pillar.', $drop->about);
        // Pictures outside deaddrops.com are ignored.
        self::assertSame([
            'overview' => 'https://deaddrops.com/db/images/fullsize/4242/1.jpg',
            'closeup' => 'https://deaddrops.com/db/images/fullsize/4242/2.png',
        ], $drop->imageUrls);
    }

    public function testReturnsNullForAMissingDrop(): void
    {
        self::assertNull((new DeaddropsComPageParser())->parse('<html><body>ERROR: no such drop</body></html>'));
    }

    public function testFindsTheHighestId(): void
    {
        self::assertSame(2775, (new DeaddropsComPageParser())->findHighestId('<a href="?page=view&id=12">a</a><a href="?page=view&amp;id=2775">b</a>'));
    }

    #[DataProvider('sizes')]
    public function testParsesSizes(string $size, ?int $expected): void
    {
        self::assertSame($expected, DeaddropsComPageParser::parseSizeInMegabytes($size));
    }

    /**
     * @return iterable<array{string, ?int}>
     */
    public static function sizes(): iterable
    {
        yield ['512 MB', 512];
        yield ['2 GB', 2048];
        yield ['1 TB', 1048576];
        yield ['1,5 GB', 1536];
        yield ['unknown', null];
    }
}
