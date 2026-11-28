<?php

namespace App\Command;

use App\Repository\ApiTokenRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:api-tokens:remove-expired', description: 'Removes the expired tokens of the mobile app')]
final readonly class RemoveExpiredApiTokensCommand
{
    public function __construct(
        private ApiTokenRepository $tokenRepository,
    ) {
    }

    public function __invoke(SymfonyStyle $io): int
    {
        $io->success(\sprintf('%d expired token(s) removed.', $this->tokenRepository->deleteExpired()));

        return Command::SUCCESS;
    }
}
