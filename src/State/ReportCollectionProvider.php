<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\ApiResource\ReportView;
use App\Entity\User;
use App\Repository\DeaddropReportRepository;
use App\Repository\DeaddropRepository;
use App\Security\DeaddropVoter;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * @implements ProviderInterface<ReportView>
 */
final readonly class ReportCollectionProvider implements ProviderInterface
{
    public const int LIMIT = 50;

    public function __construct(
        private DeaddropRepository $deaddropRepository,
        private DeaddropReportRepository $reportRepository,
        private ReportViewFactory $viewFactory,
        private Security $security,
    ) {
    }

    /**
     * @return list<ReportView>
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        $user = $this->security->getUser();
        $deaddrop = $this->deaddropRepository->findOneVisibleTo((int) ($uriVariables['deaddropId'] ?? 0), $user instanceof User ? $user : null)
            ?? throw new NotFoundHttpException('Drop not found.');
        if (!$this->security->isGranted(DeaddropVoter::VIEW_DETAILS, $deaddrop)) {
            throw new AccessDeniedHttpException('Unlock this drop to read its logbook.');
        }

        return array_map(
            $this->viewFactory->create(...),
            $this->reportRepository->findLatestFor($deaddrop, self::LIMIT, $user instanceof User ? $user : null),
        );
    }
}
