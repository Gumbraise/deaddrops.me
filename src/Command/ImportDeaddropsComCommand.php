<?php

namespace App\Command;

use App\Import\DeaddropsCom\DeaddropsComSynchronizer;
use App\Import\DeaddropsCom\ImportAlreadyRunningException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:deaddrops:import',
    description: 'Imports (or refreshes) drops from the public deaddrops.com database',
    help: <<<'HELP'
        Reads drop pages from deaddrops.com and stores them locally. Nothing is ever sent to deaddrops.com.
        The scheduler already runs it on its own (see src/Schedule.php): use this command for a manual run.

          <info>%command.full_name%</info>                    import every drop (ids 1 to the newest one)
          <info>%command.full_name% --new</info>              only drops newer than the last imported one
          <info>%command.full_name% --from=100 --to=200</info>

        Run it with <comment>--no-debug</comment> (or in the prod environment): the debug mode keeps every SQL query in memory.
        HELP,
)]
final readonly class ImportDeaddropsComCommand
{
    public function __construct(private DeaddropsComSynchronizer $synchronizer)
    {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Option(description: 'First deaddrops.com id to import')] ?int $from = null,
        #[Option(description: 'Last deaddrops.com id to import (default: newest on deaddrops.com)')] ?int $to = null,
        #[Option(name: 'new', description: 'Only import drops newer than the last imported one')] bool $onlyNew = false,
        #[Option(name: 'no-images', description: 'Do not download pictures')] bool $noImages = false,
        #[Option(description: 'Number of pages fetched in parallel')] int $concurrency = 4,
    ): int {
        try {
            $result = $this->synchronizer->synchronize(
                from: $from,
                to: $to,
                onlyNew: $onlyNew,
                withImages: !$noImages,
                concurrency: $concurrency,
                onStart: static function (int $from, int $to) use ($io): void {
                    $io->title(\sprintf('Importing deaddrops.com drops %d to %d', $from, $to));
                    $io->progressStart($to - $from + 1);
                },
                onProgress: static fn () => $io->progressAdvance(),
            );
        } catch (ImportAlreadyRunningException $e) {
            $io->warning($e->getMessage());

            return Command::FAILURE;
        } catch (\RuntimeException $e) {
            $io->error($e->getMessage().' Use --to.');

            return Command::FAILURE;
        }

        if (0 === $result->created + $result->updated + $result->skipped) {
            $io->success('Nothing to import.');

            return Command::SUCCESS;
        }

        $io->progressFinish();
        $io->success(\sprintf('%d created, %d updated, %d skipped (missing or invalid).', $result->created, $result->updated, $result->skipped));

        return Command::SUCCESS;
    }
}
