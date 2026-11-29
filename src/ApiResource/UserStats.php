<?php

namespace App\ApiResource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Post;
use App\State\Stats\RecordUsageProcessor;
use App\State\Stats\UserStatsProvider;
use App\Stats\UsageInput;

/**
 * The statistics of a subscriber: drops found and logged, time spent in the app, by day and by month. Premium.
 */
#[ApiResource(
    shortName: 'Stats',
    operations: [
        new Get(
            uriTemplate: '/me/stats',
            description: 'Totals, the last 30 days and the last 12 months.',
            security: 'is_granted("PREMIUM")',
            provider: UserStatsProvider::class,
        ),
        new Post(
            uriTemplate: '/me/activity',
            status: 204,
            description: 'The app adds the time it was in use, in seconds, to the day it was used.',
            security: 'is_granted("PREMIUM")',
            input: UsageInput::class,
            output: false,
            read: false,
            processor: RecordUsageProcessor::class,
        ),
    ],
)]
final class UserStats
{
    #[ApiProperty(identifier: true)]
    public string $id = 'me';
    #[ApiProperty(description: 'Logbook entries of each type, over all time: found, not_found, dead, note, added.')]
    public array $logs = [];
    #[ApiProperty(description: 'Distinct drops found, over all time.')]
    public int $dropsFound = 0;
    #[ApiProperty(description: 'Time spent in the app, in seconds, since it is measured.')]
    public int $secondsInApp = 0;
    /** @var list<array{date: string, found: int, logs: int, seconds: int}> */
    #[ApiProperty(description: 'The last 30 days, oldest first, days without anything included.')]
    public array $days = [];
    /** @var list<array{month: string, found: int, logs: int, seconds: int}> */
    #[ApiProperty(description: 'The last 12 months, oldest first ("2026-11").')]
    public array $months = [];
}
