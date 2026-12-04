<?php

namespace App\Command;

use App\Billing\AdMob\AdRewards;
use App\Repository\UserRepository;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * What the callback of AdMob does after an ad is watched, to try it in development: AdMob cannot reach localhost.
 */
#[AsCommand(name: 'app:ads:reward', description: 'Gives a member the tokens of one watched ad (testing)')]
final readonly class RewardAdCommand
{
    public function __construct(
        private UserRepository $userRepository,
        private AdRewards $rewards,
    ) {
    }

    public function __invoke(SymfonyStyle $io, #[Argument('Username of the member')] string $username): int
    {
        $user = $this->userRepository->findOneByUsername($username);
        if (null === $user) {
            $io->error(\sprintf('Nobody uses the username "%s".', $username));

            return Command::INVALID;
        }
        if (!$this->rewards->grant($user, 'admob:manual-'.bin2hex(random_bytes(8)))) {
            $io->warning('No tokens: the limit of the day or of the month is reached, or the member is subscribed.');

            return Command::FAILURE;
        }
        $io->success(\sprintf('@%s now has %d tokens.', $user->getUsername(), $user->getTokenBalance()));

        return Command::SUCCESS;
    }
}
