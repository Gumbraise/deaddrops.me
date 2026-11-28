<?php

namespace App\Auth;

use App\Repository\UserRepository;
use Symfony\Component\String\Slugger\AsciiSlugger;

/**
 * Picks a free username for an account created with Apple, Google or Facebook.
 */
final readonly class UsernameGenerator
{
    public function __construct(
        private UserRepository $userRepository,
    ) {
    }

    public function generate(?string $name, ?string $email): string
    {
        $source = $name ?? (null === $email ? '' : strstr($email, '@', true));
        $base = strtolower((new AsciiSlugger())->slug((string) $source, '_')->toString());
        $base = substr(trim((string) preg_replace('/[^a-z0-9_.-]+/', '', $base), '._-'), 0, 24);
        if (\strlen($base) < 3) {
            $base = 'hunter';
        }

        if (!$this->userRepository->isUsernameTaken($base)) {
            return $base;
        }

        do {
            $candidate = $base.random_int(1000, 99999);
        } while ($this->userRepository->isUsernameTaken($candidate));

        return $candidate;
    }
}
