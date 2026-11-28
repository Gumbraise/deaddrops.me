<?php

namespace App\State\Profile;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\ApiResource\Me;
use App\Profile\MeInput;
use App\State\MeFactory;
use Doctrine\ORM\EntityManagerInterface;

/**
 * @implements ProcessorInterface<MeInput, Me>
 */
final readonly class UpdateMeProcessor implements ProcessorInterface
{
    public function __construct(
        private CurrentUser $currentUser,
        private EntityManagerInterface $entityManager,
        private MeFactory $meFactory,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): Me
    {
        $user = $this->currentUser->get();
        if (null !== $data->marketingOptIn) {
            $user->setMarketingOptIn($data->marketingOptIn);
        }
        $this->entityManager->flush();

        return $this->meFactory->create($user);
    }
}
