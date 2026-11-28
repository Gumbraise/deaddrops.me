<?php

namespace App\Security;

use App\Repository\ApiTokenRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Http\AccessToken\AccessTokenHandlerInterface;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;

/**
 * Turns the Bearer token of the mobile app into its user.
 */
final readonly class ApiTokenHandler implements AccessTokenHandlerInterface
{
    public function __construct(
        private ApiTokenRepository $tokenRepository,
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function getUserBadgeFrom(#[\SensitiveParameter] string $accessToken): UserBadge
    {
        $token = str_starts_with($accessToken, ApiTokenIssuer::PREFIX) ? $this->tokenRepository->findOneByToken($accessToken) : null;
        if (null === $token || $token->isExpired()) {
            throw new BadCredentialsException('Invalid or expired token.');
        }

        if ($token->use()) {
            $this->entityManager->flush();
        }

        $user = $token->getUser();

        return new UserBadge($user->getUserIdentifier(), static fn () => $user);
    }
}
