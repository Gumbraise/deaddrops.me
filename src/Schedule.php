<?php

namespace App;

use App\Message\SynchronizeDeaddrops;
use Symfony\Component\Console\Messenger\RunCommandMessage;
use Symfony\Component\Lock\LockFactory;
use Symfony\Component\Messenger\Message\RedispatchMessage;
use Symfony\Component\Scheduler\Attribute\AsSchedule;
use Symfony\Component\Scheduler\RecurringMessage;
use Symfony\Component\Scheduler\Schedule as SymfonySchedule;
use Symfony\Component\Scheduler\ScheduleProviderInterface;
use Symfony\Contracts\Cache\CacheInterface;

/**
 * Recurring jobs, run by the "scheduler" container (messenger:consume scheduler_default).
 *
 * The scheduler only pushes each job to the "async" queue in Redis; the "worker" container runs it.
 * Its state (cache) and lock are in Redis too, so running several scheduler containers never runs a job twice.
 */
#[AsSchedule]
final class Schedule implements ScheduleProviderInterface
{
    public function __construct(
        private readonly CacheInterface $cache,
        private readonly LockFactory $lockFactory,
    ) {
    }

    public function getSchedule(): SymfonySchedule
    {
        return (new SymfonySchedule())
            ->stateful($this->cache) // ensure missed tasks are executed
            ->processOnlyLastMissedRun(true) // ensure only last missed task is run
            ->lock($this->lockFactory->createLock('scheduler-default'))

            // New drops from deaddrops.com, every hour
            ->add(RecurringMessage::cron('17 * * * *', new RedispatchMessage(new SynchronizeDeaddrops(onlyNew: true), 'async')))
            // Every drop again once a week, to refresh their status
            ->add(RecurringMessage::cron('30 3 * * 0', new RedispatchMessage(new SynchronizeDeaddrops(onlyNew: false), 'async')))
            // Expired password reset requests, every night
            ->add(RecurringMessage::cron('45 4 * * *', new RedispatchMessage(new RunCommandMessage('reset-password:remove-expired'), 'async')))
            // Expired tokens of the mobile app, every night
            ->add(RecurringMessage::cron('50 4 * * *', new RedispatchMessage(new RunCommandMessage('app:api-tokens:remove-expired'), 'async')));
    }
}
