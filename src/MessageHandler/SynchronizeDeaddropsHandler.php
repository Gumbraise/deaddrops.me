<?php

namespace App\MessageHandler;

use App\Import\DeaddropsCom\DeaddropsComSynchronizer;
use App\Import\DeaddropsCom\ImportAlreadyRunningException;
use App\Message\SynchronizeDeaddrops;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final readonly class SynchronizeDeaddropsHandler
{
    public function __construct(
        private DeaddropsComSynchronizer $synchronizer,
        private LoggerInterface $logger,
    ) {
    }

    public function __invoke(SynchronizeDeaddrops $message): void
    {
        try {
            $result = $this->synchronizer->synchronize(onlyNew: $message->onlyNew);
        } catch (ImportAlreadyRunningException) {
            $this->logger->info('deaddrops.com import skipped: another one is running.');

            return;
        }

        $this->logger->info('deaddrops.com import done: {created} created, {updated} updated, {skipped} skipped.', [
            'created' => $result->created,
            'updated' => $result->updated,
            'skipped' => $result->skipped,
        ]);
    }
}
