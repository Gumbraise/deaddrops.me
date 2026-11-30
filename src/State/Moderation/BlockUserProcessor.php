<?php

namespace App\State\Moderation;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Moderation\BlockManager;
use App\Repository\UserRepository;
use App\State\Profile\CurrentUser;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/**
 * @implements ProcessorInterface<mixed, null>
 */
final readonly class BlockUserProcessor implements ProcessorInterface
{
    public function __construct(
        private CurrentUser $currentUser,
        private UserRepository $userRepository,
        private BlockManager $blockManager,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): null
    {
        $other = $this->userRepository->findOneByUsername((string) ($uriVariables['username'] ?? ''))
            ?? throw new NotFoundHttpException('Nobody uses this username.');
        try {
            $this->blockManager->block($this->currentUser->get(), $other);
        } catch (\DomainException $e) {
            throw new UnprocessableEntityHttpException($e->getMessage(), $e);
        }

        return null;
    }
}
