<?php

namespace App\State\Push;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Push\DeviceInput;
use App\Repository\PushDeviceRepository;
use App\State\Profile\CurrentUser;

/**
 * @implements ProcessorInterface<DeviceInput, null>
 */
final readonly class UnregisterDeviceProcessor implements ProcessorInterface
{
    public function __construct(
        private CurrentUser $currentUser,
        private PushDeviceRepository $deviceRepository,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): null
    {
        $device = $this->deviceRepository->findOneBy(['token' => $data->token, 'user' => $this->currentUser->get()]);
        if (null !== $device) {
            $this->deviceRepository->deleteToken($device->getToken());
        }

        return null;
    }
}
