<?php

namespace App\State;

use App\ApiResource\ReportView;
use App\Entity\DeaddropReport;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final readonly class ReportViewFactory
{
    public function __construct(
        private UrlGeneratorInterface $urlGenerator,
    ) {
    }

    public function create(DeaddropReport $report): ReportView
    {
        $photo = $report->getPhoto();

        return new ReportView(
            id: (int) $report->getId(),
            type: $report->getType(),
            status: $report->getStatus(),
            comment: $report->getComment(),
            author: $report->getAuthor()?->getUsername(),
            visitedOn: $report->getVisitedOn(),
            photo: null === $photo ? null : $this->urlGenerator->generate('app_deaddrop_image', ['filename' => $photo], UrlGeneratorInterface::ABSOLUTE_URL),
            createdAt: $report->getCreatedAt(),
        );
    }
}
