<?php

namespace App\State\Billing;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\ApiResource\DeaddropView;
use App\Billing\DeaddropPriceInput;
use App\Entity\User;
use App\Repository\DeaddropRepository;
use App\Security\DeaddropVoter;
use App\State\DeaddropViewFactory;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Makes a drop paid, changes its price or makes it free. Selling needs a subscription, giving it away does not.
 *
 * @implements ProcessorInterface<DeaddropPriceInput, DeaddropView>
 */
final readonly class SetDeaddropPriceProcessor implements ProcessorInterface
{
    public function __construct(
        private DeaddropRepository $deaddropRepository,
        private EntityManagerInterface $entityManager,
        private DeaddropViewFactory $viewFactory,
        private Security $security,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): DeaddropView
    {
        $user = $this->security->getUser();
        $deaddrop = $this->deaddropRepository->findOneForDisplay((int) ($uriVariables['id'] ?? 0), $user instanceof User ? $user : null);
        // Someone else's drop: as if it did not exist.
        if (null === $deaddrop || !$user instanceof User || $deaddrop->getAuthor()?->getId() !== $user->getId()) {
            throw new NotFoundHttpException('Drop not found.');
        }

        if (null !== $data->tokenPrice && !$this->security->isGranted(DeaddropVoter::SET_PRICE, $deaddrop)) {
            throw new AccessDeniedHttpException('Subscribe to deaddrops.me to sell your drops for tokens.');
        }

        $deaddrop->setTokenPrice($data->tokenPrice);
        $deaddrop->touch();
        $this->entityManager->flush();

        return $this->viewFactory->create($deaddrop);
    }
}
