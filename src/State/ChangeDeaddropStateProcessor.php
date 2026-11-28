<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\ApiResource\DeaddropView;
use App\Deaddrop\DeaddropManager;
use App\Deaddrop\DeaddropStateInput;
use App\Entity\User;
use App\Repository\DeaddropRepository;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * @implements ProcessorInterface<DeaddropStateInput, DeaddropView>
 */
final readonly class ChangeDeaddropStateProcessor implements ProcessorInterface
{
    public function __construct(
        private DeaddropRepository $deaddropRepository,
        private DeaddropManager $manager,
        private DeaddropViewFactory $viewFactory,
        private Security $security,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): DeaddropView
    {
        $user = $this->security->getUser();
        $deaddrop = $this->deaddropRepository->findOneForDisplay((int) ($uriVariables['id'] ?? 0), $user instanceof User ? $user : null);
        // Someone else's drop: as if it did not exist.
        if (null === $deaddrop || null === $user || $deaddrop->getAuthor() !== $user) {
            throw new NotFoundHttpException('Drop not found.');
        }

        try {
            $this->manager->changeState($deaddrop, $data->state ?? throw new \LogicException());
        } catch (\DomainException $e) {
            throw new ConflictHttpException($e->getMessage(), $e);
        }

        return $this->viewFactory->create($deaddrop);
    }
}
