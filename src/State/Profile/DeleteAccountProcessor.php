<?php

namespace App\State\Profile;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Profile\ProfileManager;

/**
 * @implements ProcessorInterface<mixed, null>
 */
final readonly class DeleteAccountProcessor implements ProcessorInterface
{
    public function __construct(
        private CurrentUser $currentUser,
        private ProfileManager $profileManager,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): null
    {
        $this->profileManager->deleteAccount($this->currentUser->get());

        return null;
    }
}
