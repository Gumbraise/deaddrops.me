<?php

namespace App\Import\DeaddropsCom;

use App\Enum\DeaddropSource;
use App\Repository\DeaddropRepository;
use Symfony\Component\Lock\LockFactory;

/**
 * Decides which deaddrops.com ids to import and makes sure only one import runs at a time,
 * whether it was started from the console or by the scheduler (the lock lives in Redis).
 */
final readonly class DeaddropsComSynchronizer
{
    public function __construct(
        private DeaddropsComImporter $importer,
        private DeaddropRepository $deaddropRepository,
        private LockFactory $lockFactory,
    ) {
    }

    /**
     * @param callable(int $from, int $to): void|null                $onStart
     * @param callable(int $externalId, ?string $outcome): void|null $onProgress
     *
     * @throws ImportAlreadyRunningException
     * @throws \RuntimeException             when the newest id cannot be found on deaddrops.com
     */
    public function synchronize(
        ?int $from = null,
        ?int $to = null,
        bool $onlyNew = false,
        bool $withImages = true,
        int $concurrency = 4,
        ?callable $onStart = null,
        ?callable $onProgress = null,
    ): ImportResult {
        $lock = $this->lockFactory->createLock('deaddrops-com-import', ttl: 3600);
        if (!$lock->acquire()) {
            throw new ImportAlreadyRunningException();
        }

        try {
            $to ??= $this->importer->discoverHighestId() ?? throw new \RuntimeException('Could not find the newest drop id of the external database.');
            $from ??= $onlyNew ? ($this->deaddropRepository->findMaxExternalId(DeaddropSource::DeaddropsCom) ?? 0) + 1 : 1;

            if ($from > $to) {
                return new ImportResult();
            }

            if (null !== $onStart) {
                $onStart($from, $to);
            }

            return $this->importer->import($from, $to, $withImages, max(1, min(10, $concurrency)), $onProgress);
        } finally {
            $lock->release();
        }
    }
}
