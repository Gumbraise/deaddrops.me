<?php

namespace App\State\Billing;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\ApiResource\AdMobCallback;
use App\Billing\AdMob\SsvSignatureVerifier;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * Reads the callback of AdMob, once its signature is checked.
 *
 * @implements ProviderInterface<AdMobCallback>
 */
final readonly class AdMobCallbackProvider implements ProviderInterface
{
    public function __construct(
        private SsvSignatureVerifier $verifier,
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): AdMobCallback
    {
        $request = $context['request'] ?? null;
        // Not getQueryString(), which sorts the parameters
        if (null === $request || !$this->verifier->isValid((string) $request->server->get('QUERY_STRING'))) {
            throw new AccessDeniedHttpException('Invalid signature.');
        }

        return new AdMobCallback(
            $request->query->getString('transaction_id'),
            $request->query->getString('user_id'),
            $request->query->getString('ad_unit'),
        );
    }
}
