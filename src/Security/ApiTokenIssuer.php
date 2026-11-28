<?php

namespace App\Security;

use App\Entity\ApiToken;
use App\Entity\User;
use App\Repository\ApiTokenRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Issues and revokes the tokens of the mobile app.
 */
final readonly class ApiTokenIssuer
{
    public const string PREFIX = 'ddm_';

    public function __construct(
        private EntityManagerInterface $entityManager,
        private ApiTokenRepository $tokenRepository,
    ) {
    }

    /**
     * @return array{0: string, 1: ApiToken} the token in clear, shown once, and its entity
     */
    public function issue(User $user, string $device): array
    {
        $token = self::PREFIX.bin2hex(random_bytes(32));
        $apiToken = new ApiToken($user, ApiToken::hash($token), '' === trim($device) ? 'Mobile app' : trim($device));

        $this->entityManager->persist($apiToken);
        $this->entityManager->flush();

        return [$token, $apiToken];
    }

    public function revoke(string $token): void
    {
        $apiToken = $this->tokenRepository->findOneByToken($token);
        if (null !== $apiToken) {
            $this->entityManager->remove($apiToken);
            $this->entityManager->flush();
        }
    }
}
