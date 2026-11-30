<?php

namespace App\State\Moderation;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Moderation\FlagInput;
use App\Moderation\LogbookModeration;
use App\Repository\DeaddropReportRepository;
use App\Security\DeaddropVoter;
use App\State\Profile\CurrentUser;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/**
 * @implements ProcessorInterface<FlagInput, null>
 */
final readonly class FlagReportProcessor implements ProcessorInterface
{
    public function __construct(
        private CurrentUser $currentUser,
        private DeaddropReportRepository $reportRepository,
        private LogbookModeration $moderation,
        private Security $security,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): null
    {
        $entry = $this->reportRepository->find((int) ($uriVariables['id'] ?? 0));
        // Only an entry the member can read: the logbook of a drop they can see in detail
        if (null === $entry || !$this->security->isGranted(DeaddropVoter::VIEW_DETAILS, $entry->getDeaddrop())) {
            throw new NotFoundHttpException('Logbook entry not found.');
        }
        try {
            $this->moderation->flag($entry, $this->currentUser->get(), $data->reason, $data->comment);
        } catch (\DomainException $e) {
            throw new UnprocessableEntityHttpException($e->getMessage(), $e);
        }

        return null;
    }
}
