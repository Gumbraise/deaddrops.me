<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\ApiResource\ReportInput;
use App\ApiResource\ReportView;
use App\Deaddrop\DeaddropManager;
use App\Entity\User;
use App\Repository\DeaddropRepository;
use App\Security\DeaddropVoter;
use App\Storage\InvalidImageException;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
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

        $deaddrop = $this->deaddropRepository->findOneVisibleTo((int) ($uriVariables['deaddropId'] ?? 0), $user)
            ?? throw new NotFoundHttpException('Drop not found.');
        if (!$this->security->isGranted(DeaddropVoter::REPORT, $deaddrop)) {
            throw new AccessDeniedHttpException('Unlock this drop to sign its logbook.');
        }

        \assert(null !== $data->type);

        try {
            $report = $this->manager->log($deaddrop, $data->type, $user, $data->comment, $data->visitedOn, null === $data->photo ? null : (string) file_get_contents($data->photo->getPathname()));
        } catch (InvalidImageException $e) {
            throw new UnprocessableEntityHttpException($e->getMessage(), $e);
        }

        return $this->viewFactory->create($report);
    }
}
