<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\ApiResource\ReportView;
use App\Repository\DeaddropReportRepository;
use App\Repository\DeaddropRepository;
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
    ) {
    }

    /**
     * @return list<ReportView>
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        $deaddrop = $this->deaddropRepository->find((int) ($uriVariables['deaddropId'] ?? 0))
            ?? throw new NotFoundHttpException('Drop not found.');

        return array_map(
            $this->viewFactory->create(...),
            $this->reportRepository->findLatestFor($deaddrop, self::LIMIT),
        );
    }
}
