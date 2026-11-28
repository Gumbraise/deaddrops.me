<?php

namespace App\ApiResource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Link;
use ApiPlatform\Metadata\Post;
use App\Enum\DeaddropStatus;
use App\Security\DeaddropVoter;
use App\State\CreateReportProcessor;
use App\State\ReportCollectionProvider;

/**
 * A status report on a drop ("it works", "it's gone"...). Members only.
 */
#[ApiResource(
    shortName: 'Report',
    operations: [
        new GetCollection(
            uriTemplate: '/deaddrops/{deaddropId}/reports',
            uriVariables: ['deaddropId' => new Link(fromClass: DeaddropView::class)],
            requirements: ['deaddropId' => '\d+'],
            paginationEnabled: false,
            security: 'is_granted("'.DeaddropVoter::VIEW_DETAILS.'")',
            securityMessage: 'You must be logged in to see the reports.',
            provider: ReportCollectionProvider::class,
        ),
        new Post(
            uriTemplate: '/deaddrops/{deaddropId}/reports',
            uriVariables: ['deaddropId' => new Link(fromClass: DeaddropView::class)],
            requirements: ['deaddropId' => '\d+'],
            security: 'is_granted("'.DeaddropVoter::REPORT.'")',
            securityMessage: 'You must be logged in to report the status of a drop.',
            input: ReportInput::class,
            read: false,
            processor: CreateReportProcessor::class,
        ),
    ],
)]
final readonly class ReportView
{
    public function __construct(
        #[ApiProperty(identifier: true)]
        public int $id,
        public DeaddropStatus $status,
        public ?string $comment,
        public ?string $author,
        public \DateTimeImmutable $createdAt,
    ) {
    }
}
