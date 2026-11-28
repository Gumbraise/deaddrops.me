<?php

namespace App\State\Billing;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\ApiResource\DeaddropView;
use App\Billing\DeaddropUnlocker;
use App\Billing\UnlockException;
use App\Entity\User;
use App\Repository\DeaddropRepository;
use App\State\DeaddropViewFactory;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/**
 * Unlocks a paid drop with tokens, and returns it with all its details.
 *
 * @implements ProcessorInterface<mixed, DeaddropView>
 */
final readonly class UnlockDeaddropProcessor implements ProcessorInterface
{
    public function __construct(
        private DeaddropRepository $deaddropRepository,
        private DeaddropUnlocker $unlocker,
        private DeaddropViewFactory $viewFactory,
        private Security $security,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): DeaddropView
    {
        $user = $this->security->getUser();
        if (!$user instanceof User) {
            throw new AccessDeniedException();
        }
        $deaddrop = $this->deaddropRepository->findOneVisibleTo((int) ($uriVariables['id'] ?? 0), $user)
            ?? throw new NotFoundHttpException('Drop not found.');

        try {
            $this->unlocker->unlock($user, $deaddrop);
        } catch (UnlockException $e) {
            // 402: not enough tokens, the app offers to buy some
            throw $e->isMissingTokens() ? new HttpException(402, $e->getMessage(), $e) : new ConflictHttpException($e->getMessage(), $e);
        }

        return $this->viewFactory->create($deaddrop);
    }
}
