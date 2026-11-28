<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\ApiResource\ReportView;
use App\Entity\DeaddropReport;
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
            static fn (DeaddropReport $report): ReportView => self::toView($report),
            $this->reportRepository->findLatestFor($deaddrop, self::LIMIT),
        );
    }

    public static function toView(DeaddropReport $report): ReportView
    {
        return new ReportView(
            id: (int) $report->getId(),
            type: $report->getType(),
            status: $report->getStatus(),
            comment: $report->getComment(),
            author: $report->getAuthor()?->getUsername(),
            createdAt: $report->getCreatedAt(),
        );
    }
}
