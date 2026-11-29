<?php

namespace App\Tests\Functional;

use App\Billing\BillingProvider;
use App\Billing\SubscriptionStatus;
use App\Entity\DeaddropList;
use App\Entity\Subscription;
use App\Entity\User;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class WebPremiumTest extends WebTestCase
{
    use FixturesTrait;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();
        $this->client->loginUser($this->createUser('alice'));
    }

    public function testTheMapShowsTheTokensAndPushesPremium(): void
    {
        $crawler = $this->client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('header a[href="/tokens"][title="Your tokens"]', '0');
        self::assertSelectorExists('[data-controller="premium-nudge"][href="/premium"]');
        self::assertSelectorExists('a[href="/lists/add"][data-action*="deaddrop-map#withVisibleBounds"]');
    }

    public function testSubscribersAreNotNudged(): void
    {
        $this->subscribe();

        $this->client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('[data-controller="premium-nudge"]');
    }

    public function testTheTokensAndThePremiumOpenInTheModal(): void
    {
        $this->client->request('GET', '/tokens', server: ['HTTP_TURBO_FRAME' => 'modal']);
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('turbo-frame#modal');

        $this->client->request('GET', '/premium?feature=lists', server: ['HTTP_TURBO_FRAME' => 'modal']);
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('#dialog-modal-title', 'Premium');
    }

    public function testListsLeadNonSubscribersToPremium(): void
    {
        $this->client->request('GET', '/lists');
        self::assertResponseRedirects('/premium?feature=lists');

        $this->client->request('GET', '/lists/add?bbox=2,48,3,49');
        self::assertResponseRedirects('/premium?feature=lists');
    }

    public function testTheProfileShowsTheSubscriptionAndTheStatistics(): void
    {
        $this->client->request('GET', '/profile', server: ['HTTP_TURBO_FRAME' => 'modal']);
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('turbo-frame#modal', 'Go Premium');
        self::assertSelectorNotExists('#stats-title');

        $this->subscribe();
        $this->client->request('GET', '/profile', server: ['HTTP_TURBO_FRAME' => 'modal']);
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('turbo-frame#modal', 'Renews on');
        self::assertSelectorExists('#stats-title');
    }

    public function testASubscriberAddsTheVisibleDropsToANewListThenManagesIt(): void
    {
        $this->subscribe();
        $paris = $this->createDeaddrop(48.8566, 2.3522, 'Pont Neuf');
        $this->createDeaddrop(48.86, 2.35, 'Louvre');
        $this->createDeaddrop(45.764, 4.8357, 'Bellecour');

        $this->client->request('GET', '/lists/add?bbox=2.2,48.8,2.5,48.9', server: ['HTTP_TURBO_FRAME' => 'modal']);
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('#dialog-modal-description', 'Add the 2 drops visible on the map');

        $this->client->submitForm('Add 2 drops', ['add_to_list[newName]' => 'Paris walk']);
        $list = $this->em()->getRepository(DeaddropList::class)->findOneBy(['name' => 'Paris walk']);
        self::assertInstanceOf(DeaddropList::class, $list);
        self::assertResponseRedirects('/lists/'.$list->getId());

        $crawler = $this->client->request('GET', '/lists/'.$list->getId().'?sort=name');
        self::assertResponseIsSuccessful();
        self::assertSame(['Louvre', 'Pont Neuf'], $crawler->filter('ul li a[data-turbo-frame="_top"] span.truncate')->each(static fn ($node): string => $node->text()));

        // Removing a drop
        $this->client->submit($crawler->filter('form[action*="/remove/'.$paris->getId().'"]')->form());
        self::assertResponseRedirects('/lists/'.$list->getId().'?sort=name');
        $crawler = $this->client->followRedirect();
        self::assertCount(1, $crawler->filter('ul li a[data-turbo-frame="_top"]'));

        // Adding one drop to the existing list
        $this->client->request('GET', '/lists/add?deaddrop='.$paris->getId());
        $this->client->submitForm('Add 1 drop', ['add_to_list[list]' => (string) $list->getId()]);
        self::assertResponseRedirects('/lists/'.$list->getId());
        $this->client->followRedirect();
        self::assertSelectorTextContains('turbo-frame#modal', '1 drop added to "Paris walk".');

        // Deleting it
        $crawler = $this->client->request('GET', '/lists/'.$list->getId());
        $this->client->submit($crawler->filter('form[action$="/delete"]')->form());
        self::assertResponseRedirects('/lists');
        self::assertSame(0, $this->em()->getRepository(DeaddropList::class)->count([]));
    }

    public function testTheListsOfSomeoneElseDoNotExist(): void
    {
        $this->subscribe();
        $bob = $this->createUser('bob');
        $list = new DeaddropList($bob, 'Secret');
        $this->em()->persist($list);
        $this->em()->flush();

        $this->client->request('GET', '/lists/'.$list->getId());
        self::assertResponseStatusCodeSame(404);
    }

    private function subscribe(): void
    {
        $user = $this->em()->getRepository(User::class)->findOneBy(['username' => 'alice']);
        \assert($user instanceof User);
        $this->em()->persist(new Subscription($user, BillingProvider::Web, $user->getBillingId().':premium_monthly', 'premium_monthly', SubscriptionStatus::Active, new \DateTimeImmutable('+1 month'), true));
        $this->em()->flush();
    }
}
