<?php

namespace App\Controller;

use App\Entity\User;
use App\Enum\LogType;
use App\Repository\DeaddropReportRepository;
use App\Repository\SubscriptionRepository;
use App\Security\PremiumVoter;
use App\Stats\UserStatsCalculator;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * The profile of the member on the website: account, subscription, tokens and, for subscribers, statistics.
 */
final class ProfileController extends ModalController
{
    #[Route('/profile', name: 'app_profile', defaults: ['_modal' => true], methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function show(
        Request $request,
        #[CurrentUser] User $user,
        SubscriptionRepository $subscriptionRepository,
        DeaddropReportRepository $reportRepository,
        UserStatsCalculator $statsCalculator,
    ): Response {
        $premium = $this->isGranted(PremiumVoter::PREMIUM);

        return $this->renderModal($request, 'profile/show.html.twig', [
            'subscription' => $subscriptionRepository->findActiveFor($user),
            'found_count' => $reportRepository->countDeaddropsLoggedBy($user, LogType::Found),
            'stats' => $premium ? $statsCalculator->for($user) : null,
        ], title: 'Your profile');
    }
}
