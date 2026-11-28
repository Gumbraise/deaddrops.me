<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\ApiResource\ReportInput;
use App\ApiResource\ReportView;
use App\Deaddrop\DeaddropManager;
use App\Entity\User;
use App\Repository\DeaddropRepository;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/**
 * @implements ProcessorInterface<ReportInput, ReportView>
 */
final readonly class CreateReportProcessor implements ProcessorInterface
{
    public function __construct(
        private DeaddropRepository $deaddropRepository,
        private DeaddropManager $manager,
        private Security $security,
        private ReportViewFactory $viewFactory,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): ReportView
    {
        $user = $this->security->getUser();
        if (!$user instanceof User) {
            throw new AccessDeniedException();
        }

        $deaddrop = $this->deaddropRepository->find((int) ($uriVariables['deaddropId'] ?? 0))
            ?? throw new NotFoundHttpException('Drop not found.');

        \assert(null !== $data->type);

        return $this->viewFactory->create($this->manager->log($deaddrop, $data->type, $user, $data->comment, $data->visitedOn));
    }
}
