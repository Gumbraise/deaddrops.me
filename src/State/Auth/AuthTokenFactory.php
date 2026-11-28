<?php

namespace App\State\Auth;

use App\ApiResource\AuthToken;
use App\Entity\User;
use App\Security\ApiTokenIssuer;
use App\State\MeFactory;

final readonly class AuthTokenFactory
{
    public function __construct(
        private ApiTokenIssuer $issuer,
        private MeFactory $meFactory,
    ) {
    }

    public function create(User $user, string $device, bool $created = false): AuthToken
    {
        [$token, $apiToken] = $this->issuer->issue($user, $device);

        return new AuthToken($token, $apiToken->getExpiresAt(), $created, $this->meFactory->create($user));
    }
}
