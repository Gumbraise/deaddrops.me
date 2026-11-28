<?php

namespace App\Command;

use App\Repository\ApiTokenRepository;
use App\Repository\PushDeviceRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:api-tokens:remove-expired', description: 'Removes the expired tokens of the mobile app and the phones not seen for 6 months')]
final readonly class RemoveExpiredApiTokensCommand
{
    public function __construct(
        private ApiTokenRepository $tokenRepository,
        private PushDeviceRepository $deviceRepository,
    ) {
    }

    public function __invoke(SymfonyStyle $io): int
    {
        $io->success(\sprintf('%d expired token(s) removed.', $this->tokenRepository->deleteExpired()));
        $io->success(\sprintf('%d forgotten phone(s) removed.', $this->deviceRepository->deleteStale(new \DateTimeImmutable('-6 months'))));

        return Command::SUCCESS;
    }
}
