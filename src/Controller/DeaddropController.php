<?php

namespace App\Controller;

use App\ApiResource\ReportInput;
use App\Deaddrop\DeaddropManager;
use App\Deaddrop\LocationPrecision;
use App\Deaddrop\NewDeaddrop;
use App\Deaddrop\RateLimitExceededException;
use App\Entity\User;
use App\Enum\ImageKind;
use App\Enum\LogType;
use App\Form\DeaddropType;
use App\Form\ReportType;
use App\Map\MapFactory;
use App\Repository\DeaddropReportRepository;
use App\Repository\DeaddropRepository;
use App\Security\DeaddropVoter;
use App\Seo\DeaddropMeta;
use App\Storage\InvalidImageException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\UX\Map\Point;

/**
 * The drawer of the map. Each action renders a <turbo-frame id="drawer"> when loaded in the drawer,
 * or the full map page with the drawer open when the URL is opened directly.
 * A drop page opened directly has its drawer rendered by the server: search engines read it without JavaScript.
 */
final class DeaddropController extends AbstractController
{
    public const string FRAME = 'drawer';

    public function __construct(
        private readonly DeaddropRepository $deaddropRepository,
        private readonly DeaddropReportRepository $reportRepository,
    ) {
    }

    #[Route('/d/{id}', name: 'app_deaddrop_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(int $id, Request $request, MapFactory $mapFactory, DeaddropMeta $deaddropMeta): Response
    {
        if ($this->isDrawerRequest($request)) {
            return $this->renderPanel($id);
        }

        $panel = $this->renderPanel($id);
        $deaddrop = $this->deaddropRepository->find($id) ?? throw $this->createNotFoundException();
        $precise = $this->isGranted(DeaddropVoter::VIEW_DETAILS);
        $center = new Point(
            $precise ? $deaddrop->getLatitude() : LocationPrecision::approximate($deaddrop->getLatitude()),
            $precise ? $deaddrop->getLongitude() : LocationPrecision::approximate($deaddrop->getLongitude()),
        );

        return $this->render('map/index.html.twig', [
            'map' => $mapFactory->create($center, $precise ? 17 : 14),
            'open_url' => $this->generateUrl('app_deaddrop_show', ['id' => $id]),
            'drawer_content' => $panel->getContent(),
            'selected_id' => $id,
            'restore_view' => false,
            'meta' => $deaddropMeta->create($deaddrop),
        ]);
    }

    #[Route('/d/{id}/report', name: 'app_deaddrop_report', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function report(int $id, Request $request, DeaddropManager $manager, #[CurrentUser] ?User $user): Response
    {
        $deaddrop = $this->deaddropRepository->find($id) ?? throw $this->createNotFoundException();
        if (null === $user || !$this->isGranted(DeaddropVoter::REPORT, $deaddrop)) {
            return $this->redirectToRoute('app_deaddrop_show', ['id' => $id], Response::HTTP_SEE_OTHER);
        }

        $form = $this->createForm(ReportType::class, new ReportInput(), [
            'action' => $this->generateUrl('app_deaddrop_report', ['id' => $id]),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var ReportInput $input */
            $input = $form->getData();
            try {
                $manager->log($deaddrop, $input->type ?? throw new \LogicException(), $user, $input->comment);

                return $this->redirectToRoute('app_deaddrop_show', ['id' => $id], Response::HTTP_SEE_OTHER);
            } catch (RateLimitExceededException) {
                $form->addError(new FormError('You wrote many entries in a short time. Please try again later.'));
            }
        }

        return $this->renderPanel($id, $form);
    }

    #[Route('/new', name: 'app_deaddrop_new', methods: ['GET', 'POST'])]
    public function new(Request $request, DeaddropManager $manager, #[CurrentUser] ?User $user): Response
    {
        if (!$this->isDrawerRequest($request) && $request->isMethodSafe()) {
            return $this->forward(MapController::class.'::newDeaddrop');
        }

        if (null === $user || !$this->isGranted(DeaddropVoter::CREATE)) {
            return $this->render('deaddrop/new_locked.html.twig');
        }

        $data = new NewDeaddrop();
        $form = $this->createForm(DeaddropType::class, $data, ['action' => $this->generateUrl('app_deaddrop_new')]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $deaddrop = $manager->create($data, $user, $this->readPictures($form));

                return $this->redirectToRoute('app_deaddrop_show', ['id' => $deaddrop->getId()], Response::HTTP_SEE_OTHER);
            } catch (RateLimitExceededException) {
                $form->addError(new FormError('You added many drops in a short time. Please try again later.'));
            } catch (InvalidImageException $e) {
                $form->addError(new FormError($e->getMessage()));
            }
        }

        return $this->render('deaddrop/new.html.twig', [
            'form' => $form,
        ], new Response(status: $form->isSubmitted() ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK));
    }

    private function renderPanel(int $id, ?FormInterface $reportForm = null): Response
    {
        $deaddrop = $this->deaddropRepository->findOneForDisplay($id) ?? throw $this->createNotFoundException('This drop does not exist.');
        $members = $this->isGranted(DeaddropVoter::VIEW_DETAILS, $deaddrop);

        $reportForm ??= $members ? $this->createForm(ReportType::class, new ReportInput(), [
            'action' => $this->generateUrl('app_deaddrop_report', ['id' => $id]),
        ]) : null;

        $response = $this->render('deaddrop/panel.html.twig', [
            'deaddrop' => $deaddrop,
            'members' => $members,
            'reports' => $members ? $this->reportRepository->findLatestFor($deaddrop, 10) : [],
            'report_count' => $members ? $this->reportRepository->countFor($deaddrop) : null,
            'found_count' => $members ? $this->reportRepository->countFor($deaddrop, LogType::Found) : null,
            'report_form' => $reportForm,
        ], new Response(status: $reportForm?->isSubmitted() ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK));
        $response->setVary(['Turbo-Frame', 'Cookie']);

        return $response;
    }

    /**
     * @return array<value-of<ImageKind>, string>
     */
    private function readPictures(FormInterface $form): array
    {
        $pictures = [];
        foreach (ImageKind::cases() as $kind) {
            $file = $form->get('picture_'.$kind->value)->getData();
            if ($file instanceof UploadedFile && $file->isValid()) {
                $pictures[$kind->value] = (string) file_get_contents($file->getPathname());
            }
        }

        return $pictures;
    }

    private function isDrawerRequest(Request $request): bool
    {
        return self::FRAME === $request->headers->get('Turbo-Frame');
    }
}
