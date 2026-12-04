<?php

namespace App\Tests\Integration;

use Monolog\Handler\TestHandler;
use Monolog\Logger;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class PositionRedactionTest extends KernelTestCase
{
    public function testThePositionNeverReachesTheLogs(): void
    {
        $logger = static::getContainer()->get('monolog.logger');
        self::assertInstanceOf(Logger::class, $logger);
        $logger->pushHandler($handler = new TestHandler());

        $url = 'https://deaddrops.me/api/deaddrops?sort=distance&lat=48.85660&lng=2.35220&bbox=1,2,3,4';
        $logger->info('Matched route "{route}" for '.$url, ['route' => 'x', 'request_uri' => $url, 'nested' => ['uri' => $url]]);

        $record = $handler->getRecords()[0];
        $logged = $record->message.json_encode([$record->context, $record->extra], \JSON_UNESCAPED_SLASHES);
        self::assertStringNotContainsString('48.85660', $logged);
        self::assertStringNotContainsString('2.35220', $logged);
        self::assertStringContainsString('sort=distance&lat=REDACTED&lng=REDACTED&bbox=1,2,3,4', $record->context['nested']['uri']);
    }
}
