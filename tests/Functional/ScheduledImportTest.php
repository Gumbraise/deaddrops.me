<?php

namespace App\Tests\Functional;

use App\Enum\DeaddropSource;
use App\Message\SynchronizeDeaddrops;
use App\MessageHandler\SynchronizeDeaddropsHandler;
use App\Repository\DeaddropRepository;
use App\Schedule;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\Messenger\Message\RedispatchMessage;
use Symfony\Component\Scheduler\Generator\MessageContext;

final class ScheduledImportTest extends KernelTestCase
{
    use FixturesTrait;

    public function testTheScheduleSendsTheImportsToTheAsyncQueue(): void
    {
        self::bootKernel();
        $schedule = static::getContainer()->get(Schedule::class)->getSchedule();

        $messages = [];
        foreach ($schedule->getRecurringMessages() as $recurring) {
            foreach ($recurring->getMessages(new MessageContext('default', $recurring->getId(), $recurring->getTrigger(), new \DateTimeImmutable())) as $message) {
                $messages[(string) $recurring->getTrigger()] = $message;
            }
        }

        $hourly = $messages['17 * * * *'] ?? null;
        self::assertInstanceOf(RedispatchMessage::class, $hourly);
        self::assertSame('async', $hourly->transportNames);
        self::assertEquals(new SynchronizeDeaddrops(onlyNew: true), $hourly->envelope);

        $weekly = $messages['30 3 * * 0'] ?? null;
        self::assertInstanceOf(RedispatchMessage::class, $weekly);
        self::assertEquals(new SynchronizeDeaddrops(onlyNew: false), $weekly->envelope);
    }

    public function testTheHandlerImportsOnlyNewDrops(): void
    {
        self::bootKernel();
        $existing = $this->createDeaddrop();
        $existing->setExternalId(4241);
        $this->em()->flush();

        $requested = [];
        $page = (string) file_get_contents(__DIR__.'/../Fixtures/deaddrops_com_view.html');
        static::getContainer()->set('deaddrops_com.client', new MockHttpClient(static function (string $method, string $url) use (&$requested, $page): MockResponse {
            $requested[] = $url;

            return match (true) {
                'https://deaddrops.com/db/' === $url => new MockResponse('<a href="?page=view&id=4242">newest</a>'),
                str_contains($url, 'id=4242') => new MockResponse($page),
                default => new MockResponse('', ['http_code' => 404]),
            };
        }, 'https://deaddrops.com/db/'));

        static::getContainer()->get(SynchronizeDeaddropsHandler::class)(new SynchronizeDeaddrops(onlyNew: true));

        // Only the index and drop 4242 (the last known one is 4241); pictures failed with a 404.
        self::assertSame('https://deaddrops.com/db/', $requested[0]);
        self::assertStringContainsString('id=4242', $requested[1]);
        self::assertNotContains(true, array_map(static fn (string $url): bool => str_contains($url, 'id=4241'), $requested));

        $imported = static::getContainer()->get(DeaddropRepository::class)->findOneByExternalId(DeaddropSource::DeaddropsCom, 4242);
        self::assertNotNull($imported);
        self::assertSame('Under the bridge', $imported->getName());
    }
}
