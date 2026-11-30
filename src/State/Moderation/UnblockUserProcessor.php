<?php

namespace App\State\Moderation;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Moderation\BlockManager;
use App\Repository\UserRepository;
use App\State\Profile\CurrentUser;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * @implements ProcessorInterface<mixed, null>
 */
final readonly class UnblockUserProcessor implements ProcessorInterface
{
    public function __construct(
        private CurrentUser $currentUser,
        private UserRepository $userRepository,
        private BlockManager $blockManager,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): null
    {
        $user = $this->currentUser->get();
        $other = $this->userRepository->findOneByUsername((string) ($uriVariables['username'] ?? ''));
        if (null === $other || !$this->blockManager->hasBlocked($user, $other)) {
            throw new NotFoundHttpException('You did not block this member.');
        }
        $this->blockManager->unblock($user, $other);

        return null;
    }
}
