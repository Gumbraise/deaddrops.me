<?php

namespace App\State\Push;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\PushDevice;
use App\Push\DeviceInput;
use App\Repository\PushDeviceRepository;
use App\State\Profile\CurrentUser;
use Doctrine\ORM\EntityManagerInterface;

/**
 * @implements ProcessorInterface<DeviceInput, null>
 */
final readonly class RegisterDeviceProcessor implements ProcessorInterface
{
    public function __construct(
        private CurrentUser $currentUser,
        private PushDeviceRepository $deviceRepository,
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): null
    {
        $user = $this->currentUser->get();
        \assert(null !== $data->platform);

        $device = $this->deviceRepository->findOneBy(['token' => $data->token]);
        if (null === $device) {
            $this->entityManager->persist(new PushDevice($user, $data->token, $data->platform));
        } else {
            // The same phone, maybe now used with another account
            $device->refresh($user, $data->platform);
        }
        $this->entityManager->flush();

        return null;
    }
}
