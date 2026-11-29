<?php

namespace App\State\Stats;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\ApiResource\UserStats;
use App\State\Profile\CurrentUser;
use App\Stats\UserStatsCalculator;

/**
 * @implements ProviderInterface<UserStats>
 */
final readonly class UserStatsProvider implements ProviderInterface
{
    public function __construct(
        private UserStatsCalculator $calculator,
        private CurrentUser $currentUser,
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): UserStats
    {
        return $this->calculator->for($this->currentUser->get());
    }
}
