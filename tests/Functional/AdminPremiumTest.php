<?php

namespace App\Tests\Functional;

use App\Billing\SubscriptionManager;
use App\Entity\PushDevice;
use App\Entity\User;
use App\Push\PushPlatform;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class AdminPremiumTest extends WebTestCase
{
    use FixturesTrait;
    use JsonApiTrait;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();
        $this->createUser('root')->setRoles(['ROLE_ADMIN']);
        $this->createUser('bob');
        $this->em()->flush();
    }

    public function testAnAdministratorHasPremiumWithoutASubscription(): void
    {
        $this->token = $this->loginWithToken('root');
        $me = $this->api('GET', '/api/me');
        self::assertTrue($me['subscribed']);
        self::assertNull($me['subscriptionExpiresAt'] ?? null);
        self::assertSame(0, $this->api('GET', '/api/me/ad-reward')['remaining']);
        self::assertTrue(static::getContainer()->get(SubscriptionManager::class)->isSubscribed($this->user('root')));
        self::assertFalse(static::getContainer()->get(SubscriptionManager::class)->isSubscribed($this->user('bob')));
    }

    public function testTheWebsiteSellsNothingToAnAdministrator(): void
    {
        $this->client->loginUser($this->user('root'));
        $this->client->request('GET', '/premium', server: ['HTTP_TURBO_FRAME' => 'modal']);
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('turbo-frame', 'included with your administrator account');
        self::assertSelectorNotExists('[data-revenuecat-offering-value="premium"]');

        $this->client->request('GET', '/profile', server: ['HTTP_TURBO_FRAME' => 'modal']);
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('turbo-frame', 'Included with your administrator account');
        self::assertSelectorTextNotContains('turbo-frame', 'Go Premium');
    }

    public function testNewsForPremiumMembersReachAdministrators(): void
    {
        foreach (['root', 'bob'] as $username) {
            $user = $this->user($username)->setMarketingOptIn(true);
            $this->em()->persist(new PushDevice($user, $username.'-phone', PushPlatform::Ios));
        }
        $this->em()->flush();

        $users = static::getContainer()->get(UserRepository::class);
        $names = static fn (string $audience): array => array_map(static fn (User $user): string => $user->getUsername(), $users->findBroadcastRecipients($audience));
        self::assertSame(['root'], $names('premium'));
        self::assertSame(['bob'], $names('free'));
    }

    private function user(string $username): User
    {
        return $this->em()->getRepository(User::class)->findOneBy(['username' => $username]);
    }
}
