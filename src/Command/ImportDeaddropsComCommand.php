<?php

namespace App\Command;

use App\Enum\DeaddropSource;
use App\Import\DeaddropsCom\DeaddropsComImporter;
use App\Repository\DeaddropRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Lock\LockFactory;

#[AsCommand(
    name: 'app:deaddrops:import',
    description: 'Imports (or refreshes) drops from the public deaddrops.com database',
    help: <<<'HELP'
        Reads drop pages from deaddrops.com and stores them locally. Nothing is ever sent to deaddrops.com.

          <info>%command.full_name%</info>                    import every drop (ids 1 to the newest one)
          <info>%command.full_name% --new</info>              only drops newer than the last imported one
          <info>%command.full_name% --from=100 --to=200</info>

        Run it with <comment>--no-debug</comment> (or in the prod environment): the debug mode keeps every SQL query in memory.
        HELP,
)]
final class ImportDeaddropsComCommand
{
    public function __construct(
        private readonly DeaddropsComImporter $importer,
        private readonly DeaddropRepository $deaddropRepository,
        private readonly LockFactory $lockFactory,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Option(description: 'First deaddrops.com id to import')] ?int $from = null,
        #[Option(description: 'Last deaddrops.com id to import (default: newest on deaddrops.com)')] ?int $to = null,
        #[Option(name: 'new', description: 'Only import drops newer than the last imported one')] bool $onlyNew = false,
        #[Option(name: 'no-images', description: 'Do not download pictures')] bool $noImages = false,
        #[Option(description: 'Number of pages fetched in parallel')] int $concurrency = 4,
    ): int {
        $lock = $this->lockFactory->createLock('deaddrops-com-import', ttl: 3600);
        if (!$lock->acquire()) {
            $io->warning('Another import is already running.');

            return Command::FAILURE;
        }

        try {
            $to ??= $this->importer->discoverHighestId();
            if (null === $to) {
                $io->error('Could not find the newest drop id on deaddrops.com, use --to.');

                return Command::FAILURE;
            }
            $from ??= $onlyNew ? ($this->deaddropRepository->findMaxExternalId(DeaddropSource::DeaddropsCom) ?? 0) + 1 : 1;

            if ($from > $to) {
                $io->success('Nothing to import.');

                return Command::SUCCESS;
            }

            $io->title(\sprintf('Importing deaddrops.com drops %d to %d', $from, $to));
            $io->progressStart($to - $from + 1);
            $result = $this->importer->import(
                $from,
                $to,
                withImages: !$noImages,
                concurrency: max(1, min(10, $concurrency)),
                onProgress: static fn () => $io->progressAdvance(),
            );
            $io->progressFinish();

            $io->success(\sprintf('%d created, %d updated, %d skipped (missing or invalid).', $result->created, $result->updated, $result->skipped));

            return Command::SUCCESS;
        } finally {
            $lock->release();
        }
    }
}
