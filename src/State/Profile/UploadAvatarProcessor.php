<?php

namespace App\State\Profile;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\ApiResource\Me;
use App\Profile\AvatarInput;
use App\Profile\ProfileManager;
use App\State\MeFactory;
use App\Storage\InvalidImageException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/**
 * @implements ProcessorInterface<AvatarInput, Me>
 */
final readonly class UploadAvatarProcessor implements ProcessorInterface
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
        \assert(null !== $data->file);

        try {
            $this->profileManager->changeAvatar($user, (string) file_get_contents($data->file->getPathname()));
        } catch (InvalidImageException $e) {
            throw new UnprocessableEntityHttpException($e->getMessage(), $e);
        }

        return $this->meFactory->create($user);
    }
}
