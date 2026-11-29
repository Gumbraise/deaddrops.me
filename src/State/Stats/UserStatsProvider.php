<?php

namespace App\State\Stats;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\ApiResource\UserStats;
use App\Enum\LogType;
use App\Repository\AppUsageDayRepository;
use App\Repository\DeaddropReportRepository;
use App\State\Profile\CurrentUser;
use Psr\Clock\ClockInterface;

/**
 * @implements ProviderInterface<UserStats>
 */
final readonly class UserStatsProvider implements ProviderInterface
{
    private const int DAYS = 30;
    private const int MONTHS = 12;

    public function __construct(
        private DeaddropReportRepository $reportRepository,
        private AppUsageDayRepository $usageRepository,
        private CurrentUser $currentUser,
        private ClockInterface $clock,
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): UserStats
    {
        $user = $this->currentUser->get();
        $today = $this->clock->now()->setTime(0, 0);
        $firstDay = $today->modify(\sprintf('-%d days', self::DAYS - 1));
        $firstMonth = $today->modify('first day of this month')->modify(\sprintf('-%d months', self::MONTHS - 1));

        $stats = new UserStats();
        $stats->logs = $this->reportRepository->countByTypeFor($user);
        $stats->dropsFound = $this->reportRepository->countDeaddropsLoggedBy($user, LogType::Found);
        $stats->secondsInApp = $this->usageRepository->totalSeconds($user);

        $days = [];
        for ($day = $firstDay; $day <= $today; $day = $day->modify('+1 day')) {
            $days[$day->format('Y-m-d')] = ['date' => $day->format('Y-m-d'), 'found' => 0, 'logs' => 0, 'seconds' => 0];
        }
        $months = [];
        for ($month = $firstMonth; $month <= $today; $month = $month->modify('+1 month')) {
            $months[$month->format('Y-m')] = ['month' => $month->format('Y-m'), 'found' => 0, 'logs' => 0, 'seconds' => 0];
        }

        foreach ($this->reportRepository->findVisitsBy($user, $firstMonth) as $visit) {
            $found = LogType::Found === $visit['type'] ? 1 : 0;
            if (isset($days[$key = $visit['visitedOn']->format('Y-m-d')])) {
                ++$days[$key]['logs'];
                $days[$key]['found'] += $found;
            }
            if (isset($months[$key = $visit['visitedOn']->format('Y-m')])) {
                ++$months[$key]['logs'];
                $months[$key]['found'] += $found;
            }
        }

        foreach ($this->usageRepository->findSince($user, $firstMonth) as $usage) {
            if (isset($days[$key = $usage->getDay()->format('Y-m-d')])) {
                $days[$key]['seconds'] += $usage->getSeconds();
            }
            if (isset($months[$key = $usage->getDay()->format('Y-m')])) {
                $months[$key]['seconds'] += $usage->getSeconds();
            }
        }

        $stats->days = array_values($days);
        $stats->months = array_values($months);

        return $stats;
    }
}
