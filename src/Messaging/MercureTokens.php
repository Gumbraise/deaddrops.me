<?php

namespace App\Messaging;

use App\Entity\User;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mercure\HubInterface;
use Symfony\Component\Mercure\Jwt\Grant;

/**
 * Subscriber tokens of the mobile app: each user may only listen to their own topic.
 */
final readonly class MercureTokens
{
    public const string LIFETIME = '+12 hours';

    public function __construct(
        private HubInterface $hub,
        #[Autowire('%env(MERCURE_JWT_ISSUER)%')]
        private string $issuer,
    ) {
    }

    /**
     * @return array{token: string, expiresAt: \DateTimeImmutable}
     */
    public function forUser(User $user): array
    {
        $expiresAt = new \DateTimeImmutable(self::LIFETIME);
        $factory = $this->hub->getFactory() ?? throw new \LogicException('The Mercure hub has no token factory.');

        return [
            'token' => $factory->create(
                [new Grant([Grant::ACTION_SUBSCRIBE], [Realtime::topic($user)])],
                ['iss' => $this->issuer, 'sub' => 'user-'.$user->getId(), 'client_id' => 'mobile', 'exp' => $expiresAt],
            ),
            'expiresAt' => $expiresAt,
        ];
    }

    public function hubUrl(): string
    {
        return $this->hub->getPublicUrl();
    }
}
