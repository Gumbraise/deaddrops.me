<?php

namespace App\Controller;

use App\Billing\Catalog;
use App\Entity\User;
use App\Repository\SubscriptionRepository;
use App\Repository\TokenTransactionRepository;
use App\Seo\PageMeta;
use App\Seo\Seo;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Tokens and the subscription on the website. Payments go through RevenueCat Web Billing, in the browser:
 * RevenueCat then notifies the API (webhook), which credits the tokens or the subscription.
 */
final class BillingController extends AbstractController
{
    public function __construct(
        private readonly Seo $seo,
        #[Autowire('%env(REVENUECAT_WEB_API_KEY)%')]
        private readonly string $revenueCatWebKey,
    ) {
    }

    #[Route('/tokens', name: 'app_tokens', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function tokens(#[CurrentUser] User $user, TokenTransactionRepository $transactionRepository): Response
    {
        return $this->render('billing/tokens.html.twig', [
            'meta' => $this->meta('Your tokens — deaddrops.me', 'Unlock paid drops with tokens.', 'app_tokens'),
            'transactions' => $transactionRepository->findLatestFor($user, 30),
            'packs' => Catalog::TOKEN_PACKS,
            'revenuecat_key' => $this->revenueCatWebKey,
        ]);
    }

    #[Route('/premium', name: 'app_premium', methods: ['GET'])]
    public function premium(#[CurrentUser] ?User $user, SubscriptionRepository $subscriptionRepository): Response
    {
        return $this->render('billing/premium.html.twig', [
            'meta' => $this->meta('deaddrops.me Premium', 'Get tokens every month and sell your own drops for tokens.', 'app_premium'),
            'subscription' => null === $user ? null : $subscriptionRepository->findActiveFor($user),
            'monthly_tokens' => Catalog::SUBSCRIPTIONS['premium_monthly'],
            'creator_share' => Catalog::CREATOR_SHARE_PERCENT,
            'revenuecat_key' => $this->revenueCatWebKey,
        ]);
    }

    private function meta(string $title, string $description, string $route): PageMeta
    {
        $meta = $this->seo->page(title: $title, description: $description, route: $route);

        // Account pages: kept out of search engines
        return new PageMeta($meta->title, $meta->description, $meta->canonical, $meta->image, $meta->imageAlt, $meta->type, indexable: false);
    }
}
