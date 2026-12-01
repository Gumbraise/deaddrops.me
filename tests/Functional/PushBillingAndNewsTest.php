<?php

namespace App\Tests\Functional;

use App\Billing\BillingProvider;
use App\Billing\RevenueCat\RevenueCatClient;
use App\Billing\RevenueCat\RevenueCatConsumer;
use App\Billing\SubscriptionStatus;
use App\Entity\PushDevice;
use App\Entity\Subscription;
use App\Entity\User;
use App\Push\PushPlatform;
use App\Push\SendPushNotification;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\Messenger\Transport\InMemory\InMemoryTransport;
use Symfony\Component\RemoteEvent\RemoteEvent;

final class PushBillingAndNewsTest extends KernelTestCase
{
    use FixturesTrait;

    protected function setUp(): void
    {
        self::bootKernel();
    }

    public function testAPurchaseAndTheMonthlyTokensReachThePhone(): void
    {
        $alice = $this->withPhone($this->createUser('alice'));
        $expires = (new \DateTimeImmutable('+1 month'))->format(\DATE_ATOM);
        static::getContainer()->set(RevenueCatClient::class, new RevenueCatClient(
            new MockHttpClient(fn (): MockResponse => new MockResponse(json_encode(['subscriber' => ['subscriptions' => [
                'premium_monthly' => ['store' => 'app_store', 'expires_date' => $expires, 'unsubscribe_detected_at' => null, 'billing_issues_detected_at' => null, 'refunded_at' => null],
            ]]]))),
            'sk_test',
        ));

        $this->consume($alice, 'evt-1', ['type' => 'NON_RENEWING_PURCHASE', 'product_id' => 'tokens_500', 'transaction_id' => 'T1', 'store' => 'APP_STORE']);
        $this->consume($alice, 'evt-1-again', ['type' => 'NON_RENEWING_PURCHASE', 'product_id' => 'tokens_500', 'transaction_id' => 'T1', 'store' => 'APP_STORE']);
        $this->consume($alice, 'evt-2', ['type' => 'INITIAL_PURCHASE', 'product_id' => 'premium_monthly', 'transaction_id' => 'S1', 'store' => 'APP_STORE']);

        $pushes = $this->queuedPushes();
        self::assertCount(2, $pushes, 'A purchase replayed by RevenueCat is notified once.');
        self::assertSame('Tokens added', $pushes[0]->title);
        self::assertStringContainsString('+500 tokens', $pushes[0]->body);
        self::assertSame('deaddrops://wallet', $pushes[0]->data['url']);
        self::assertSame('Premium', $pushes[1]->title);
        self::assertStringContainsString('100 monthly tokens', $pushes[1]->body);
    }

    public function testNewsOnlyReachTheMembersWhoAcceptedThem(): void
    {
        $this->withPhone($this->createUser('fan')->setMarketingOptIn(true));
        $premium = $this->withPhone($this->createUser('subscriber')->setMarketingOptIn(true));
        $this->withPhone($this->createUser('quiet'));
        $this->createUser('nophone')->setMarketingOptIn(true);
        $this->em()->persist(new Subscription($premium, BillingProvider::Apple, 'sub-1', 'premium_monthly', SubscriptionStatus::Active, new \DateTimeImmutable('+1 month'), true));
        $this->em()->flush();

        $command = new CommandTester((new Application(self::$kernel))->find('app:push:broadcast'));

        $command->execute(['title' => 'Premium', 'message' => 'Offline lists are here.']);
        self::assertStringContainsString('2 member(s) would receive', $command->getDisplay());
        self::assertSame([], $this->queuedPushes(), 'Nothing is sent without --send.');

        $command->execute(['title' => 'Premium', 'message' => 'Offline lists are here.', '--audience' => 'free', '--send' => true]);
        $pushes = $this->queuedPushes();
        self::assertSame(['fan-phone'], array_map(static fn (SendPushNotification $p): string => $p->token, $pushes));
        self::assertSame('deaddrops://premium', $pushes[0]->data['url']);

        $command->execute(['title' => 'Thanks', 'message' => 'For hunting with us.', '--audience' => 'premium', '--send' => true]);
        self::assertSame('subscriber-phone', $this->queuedPushes()[1]->token);

        self::assertSame(2, $command->execute(['title' => 'x', 'message' => 'y', '--url' => 'https://example.test']));
    }

    private function withPhone(User $user): User
    {
        $this->em()->persist(new PushDevice($user, $user->getUsername().'-phone', PushPlatform::Ios));
        $this->em()->flush();

        return $user;
    }

    private function consume(User $user, string $id, array $event): void
    {
        $event += ['id' => $id, 'app_user_id' => $user->getBillingId()];
        static::getContainer()->get(RevenueCatConsumer::class)->consume(new RemoteEvent($event['type'], $id, $event));
    }

    /**
     * @return list<SendPushNotification>
     */
    private function queuedPushes(): array
    {
        $transport = static::getContainer()->get('messenger.transport.async');
        \assert($transport instanceof InMemoryTransport);

        return array_values(array_filter(array_map(static fn ($envelope) => $envelope->getMessage(), $transport->getSent()), static fn ($m): bool => $m instanceof SendPushNotification));
    }
}
