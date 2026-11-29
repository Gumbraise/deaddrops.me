<?php

namespace App\Controller;

use App\Billing\Catalog;
use App\Entity\User;
use App\Repository\SubscriptionRepository;
use App\Repository\TokenTransactionRepository;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Tokens and the subscription on the website, in the modal over the map. Payments go through RevenueCat Web
 * Billing, in the browser: RevenueCat then notifies the API (webhook), which credits the tokens or the subscription.
 */
final class BillingController extends ModalController
{
    /** The Premium features a visitor may have tried, to tell them why the subscription opened. */
    private const array FEATURES = [
        'lists' => 'Lists are a Premium feature.',
        'sort' => 'Sorting drops is a Premium feature.',
        'stats' => 'Your statistics are a Premium feature.',
        'offline' => 'Offline drops are a Premium feature.',
    ];

    public function __construct(
        #[Autowire('%env(REVENUECAT_WEB_API_KEY)%')]
        private readonly string $revenueCatWebKey,
    ) {
    }

    #[Route('/tokens', name: 'app_tokens', defaults: ['_modal' => true], methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function tokens(Request $request, #[CurrentUser] User $user, TokenTransactionRepository $transactionRepository): Response
    {
        return $this->renderModal($request, 'billing/tokens.html.twig', [
            'transactions' => $transactionRepository->findLatestFor($user, 30),
            'packs' => Catalog::TOKEN_PACKS,
            'revenuecat_key' => $this->revenueCatWebKey,
        ], title: 'Your tokens');
    }

    #[Route('/premium', name: 'app_premium', defaults: ['_modal' => true], methods: ['GET'])]
    public function premium(Request $request, #[CurrentUser] ?User $user, SubscriptionRepository $subscriptionRepository): Response
    {
        return $this->renderModal($request, 'billing/premium.html.twig', [
            'subscription' => null === $user ? null : $subscriptionRepository->findActiveFor($user),
            'feature' => self::FEATURES[$request->query->getString('feature')] ?? null,
            'monthly_tokens' => Catalog::SUBSCRIPTIONS['premium_monthly'],
            'creator_share' => Catalog::CREATOR_SHARE_PERCENT,
            'revenuecat_key' => $this->revenueCatWebKey,
        ], title: 'deaddrops.me Premium');
    }
}
