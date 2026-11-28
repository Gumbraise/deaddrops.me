<?php

namespace App\State\Profile;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\ApiResource\Me;
use App\Profile\ProfileManager;
use App\State\MeFactory;

/**
 * @implements ProcessorInterface<mixed, Me>
 */
final readonly class RemoveAvatarProcessor implements ProcessorInterface
{
    public function __construct(
        private CurrentUser $currentUser,
        private ProfileManager $profileManager,
        private MeFactory $meFactory,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): Me
    {
        $user = $this->currentUser->get();
        $this->profileManager->changeAvatar($user, null);

        return $this->meFactory->create($user);
    }
}
