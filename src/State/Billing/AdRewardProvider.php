<?php

namespace App\State\Billing;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\ApiResource\AdReward;
use App\Billing\AdMob\AdRewards;
use App\Billing\Catalog;
use App\Entity\User;
use Symfony\Bundle\SecurityBundle\Security;

/**
 * @implements ProviderInterface<AdReward>
 */
final readonly class AdRewardProvider implements ProviderInterface
{
    public function __construct(
        private AdRewards $rewards,
        private Security $security,
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): AdReward
    {
        $user = $this->security->getUser();
        \assert($user instanceof User);

        return new AdReward(Catalog::AD_REWARD_TOKENS, $this->rewards->isEnabled() ? $this->rewards->remaining($user) : 0);
    }
}
