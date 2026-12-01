<?php

namespace App\Command;

use App\Push\PushNotifier;
use App\Repository\UserRepository;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * News and offers by notification, only to the members who accepted them in their settings. Without --send it only
 * counts the recipients, so a message is never sent by mistake.
 */
#[AsCommand(name: 'app:push:broadcast', description: 'Sends a news notification to the members who accepted news and offers')]
final readonly class BroadcastPushCommand
{
    private const array AUDIENCES = ['all', 'free', 'premium'];

    public function __construct(
        private UserRepository $userRepository,
        private PushNotifier $notifier,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Argument('Title of the notification')] string $title,
        #[Argument('Text of the notification (180 characters at most)')] string $message,
        #[Option('Who receives it: "all", "free" (not subscribed) or "premium"')] string $audience = 'all',
        #[Option('Screen the notification opens in the app')] string $url = 'deaddrops://premium',
        #[Option('Send it for real; without it, only counts the recipients')] bool $send = false,
    ): int {
        if (!\in_array($audience, self::AUDIENCES, true)) {
            $io->error(\sprintf('The audience is "all", "free" or "premium", not "%s".', $audience));

            return Command::INVALID;
        }
        if (!str_starts_with($url, 'deaddrops://')) {
            $io->error('The link opens a screen of the app: it starts with deaddrops://.');

            return Command::INVALID;
        }

        $recipients = $this->userRepository->findBroadcastRecipients($audience);
        if (!$send) {
            $io->note(\sprintf('%d member(s) would receive “%s”. Add --send to send it.', \count($recipients), $title));

            return Command::SUCCESS;
        }

        foreach ($recipients as $user) {
            $this->notifier->notify($user, $title, $message, $url, ['kind' => 'news']);
        }
        $io->success(\sprintf('Sent to %d member(s).', \count($recipients)));

        return Command::SUCCESS;
    }
}
