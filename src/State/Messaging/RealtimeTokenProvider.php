<?php

namespace App\State\Messaging;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\ApiResource\RealtimeToken;
use App\Messaging\MercureTokens;
use App\Messaging\Realtime;
use App\State\Profile\CurrentUser;

/**
 * @implements ProviderInterface<RealtimeToken>
 */
final readonly class RealtimeTokenProvider implements ProviderInterface
{
    public function __construct(
        private CurrentUser $currentUser,
        private MercureTokens $tokens,
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): RealtimeToken
    {
        $user = $this->currentUser->get();
        $token = $this->tokens->forUser($user);

        return new RealtimeToken(Realtime::topic($user), $this->tokens->hubUrl(), $token['token'], $token['expiresAt']);
    }
}
