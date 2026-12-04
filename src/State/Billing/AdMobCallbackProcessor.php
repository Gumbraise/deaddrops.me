<?php

namespace App\State\Billing;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\ApiResource\AdMobCallback;
use App\Billing\AdMob\RewardedAdWatched;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * Hands the verified callback to the worker.
 *
 * @implements ProcessorInterface<AdMobCallback, null>
 */
final readonly class AdMobCallbackProcessor implements ProcessorInterface
{
    public function __construct(
        private MessageBusInterface $bus,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): null
    {
        $this->bus->dispatch(new RewardedAdWatched($data->transactionId, $data->billingId, $data->adUnit));

        return null;
    }
}
