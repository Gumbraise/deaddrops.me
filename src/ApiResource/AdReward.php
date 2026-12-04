<?php

namespace App\ApiResource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use App\State\Billing\AdRewardProvider;

/**
 * Whether the user can watch an ad for tokens right now. The tokens come once AdMob confirms the ad was watched.
 */
#[ApiResource(
    shortName: 'AdReward',
    operations: [
        new Get(
            uriTemplate: '/me/ad-reward',
            security: 'is_granted("ROLE_USER")',
            provider: AdRewardProvider::class,
        ),
    ],
)]
final readonly class AdReward
{
    public function __construct(
        #[ApiProperty(identifier: true)]
        public int $tokens,
        #[ApiProperty(description: 'Ads left today. 0 for subscribers, and when rewards are not set up.')]
        public int $remaining,
    ) {
    }
}
