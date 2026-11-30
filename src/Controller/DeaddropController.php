<?php

namespace App\Controller;

use App\ApiResource\ReportInput;
use App\Billing\DeaddropUnlocker;
use App\Billing\UnlockException;
use App\Deaddrop\DeaddropManager;
use App\Deaddrop\LocationPrecision;
use App\Deaddrop\NewDeaddrop;
use App\Deaddrop\RateLimitExceededException;
use App\Entity\Deaddrop;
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
use App\Seo\PageMeta;
use App\Storage\InvalidImageException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;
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
        $panel = $this->renderPanel($id);
        if ($this->isDrawerRequest($request)) {
            return $panel;
        }

        $deaddrop = $this->deaddropRepository->findOneVisibleTo($id, $this->getAppUser()) ?? throw $this->createNotFoundException();

        return $this->renderMapPage($mapFactory, $deaddrop, $panel, $deaddropMeta->create($deaddrop));
    }

    /**
     * Unlocks a paid drop with tokens, then shows it.
     */
    #[Route('/d/{id}/unlock', name: 'app_deaddrop_unlock', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function unlock(int $id, Request $request, DeaddropUnlocker $unlocker, #[CurrentUser] User $user): Response
    {
        $deaddrop = $this->deaddropRepository->findOneVisibleTo($id, $user) ?? throw $this->createNotFoundException();
        if (!$this->isCsrfTokenValid('unlock-'.$id, $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        try {
            $unlocker->unlock($user, $deaddrop);
        } catch (UnlockException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('app_deaddrop_show', ['id' => $id], Response::HTTP_SEE_OTHER);
    }

    /**
     * Signs the logbook of a drop. Replaces the content of the drawer; the full map page when opened directly.
     */
    #[Route('/d/{id}/log', name: 'app_deaddrop_log', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function log(int $id, Request $request, DeaddropManager $manager, MapFactory $mapFactory, DeaddropMeta $deaddropMeta, #[CurrentUser] ?User $user): Response
    {
        $deaddrop = $this->deaddropRepository->findOneVisibleTo($id, $user) ?? throw $this->createNotFoundException();
        if (null === $user || !$this->isGranted(DeaddropVoter::REPORT, $deaddrop)) {
            return $this->redirectToRoute('app_deaddrop_show', ['id' => $id], Response::HTTP_SEE_OTHER);
        }

        $input = new ReportInput();
        $input->visitedOn = new \DateTimeImmutable('today');
        $form = $this->createForm(ReportType::class, $input, [
            'action' => $this->generateUrl('app_deaddrop_log', ['id' => $id]),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $photo = $form->get('photo')->getData();
            try {
                $manager->log(
                    $deaddrop,
                    $input->type ?? throw new \LogicException(),
                    $user,
                    $input->comment,
                    $input->visitedOn,
                    $photo instanceof UploadedFile && $photo->isValid() ? (string) file_get_contents($photo->getPathname()) : null,
                );

                return $this->redirectToRoute('app_deaddrop_show', ['id' => $id], Response::HTTP_SEE_OTHER);
            } catch (RateLimitExceededException) {
                $form->addError(new FormError('You wrote many entries in a short time. Please try again later.'));
            } catch (InvalidImageException $e) {
                $form->get('photo')->addError(new FormError($e->getMessage()));
            }
        }

        $panel = $this->render('deaddrop/log.html.twig', [
            'deaddrop' => $deaddrop,
            'form' => $form,
        ], new Response(status: $form->isSubmitted() ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK));

        if ($this->isDrawerRequest($request)) {
            return $panel;
        }

        return $this->renderMapPage($mapFactory, $deaddrop, $panel, $deaddropMeta->create($deaddrop)->withoutIndexing(), $this->generateUrl('app_deaddrop_log', ['id' => $id]));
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

    private function renderPanel(int $id): Response
    {
        $deaddrop = $this->deaddropRepository->findOneForDisplay($id, $this->getAppUser()) ?? throw $this->createNotFoundException('This drop does not exist.');
        $members = $this->isGranted(DeaddropVoter::VIEW_DETAILS, $deaddrop);

        $response = $this->render('deaddrop/panel.html.twig', [
            'deaddrop' => $deaddrop,
            'members' => $members,
            'reports' => $members ? $this->reportRepository->findLatestFor($deaddrop, 20, $this->getAppUser()) : [],
            'report_count' => $members ? $this->reportRepository->countFor($deaddrop) : null,
            'found_count' => $members ? $this->reportRepository->countFor($deaddrop, LogType::Found) : null,
        ]);
        $response->setVary(['Turbo-Frame', 'Cookie']);

        return $response;
    }

    /**
     * The map centered on a drop, with the drawer already rendered by the server.
     */
    private function renderMapPage(MapFactory $mapFactory, Deaddrop $deaddrop, Response $panel, PageMeta $meta, ?string $openUrl = null): Response
    {
        $precise = $this->isGranted(DeaddropVoter::VIEW_DETAILS, $deaddrop);
        $center = new Point(
            $precise ? $deaddrop->getLatitude() : LocationPrecision::approximate($deaddrop->getLatitude()),
            $precise ? $deaddrop->getLongitude() : LocationPrecision::approximate($deaddrop->getLongitude()),
        );

        return $this->render('map/index.html.twig', [
            'map' => $mapFactory->create($center, $precise ? 17 : 14),
            'open_url' => $openUrl ?? $this->generateUrl('app_deaddrop_show', ['id' => $deaddrop->getId()]),
            'drawer_content' => $panel->getContent(),
            'selected_id' => $deaddrop->getId(),
            'restore_view' => false,
            'meta' => $meta,
        ], new Response(status: $panel->getStatusCode()));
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

    private function getAppUser(): ?User
    {
        $user = $this->getUser();

        return $user instanceof User ? $user : null;
    }

    private function isDrawerRequest(Request $request): bool
    {
        return self::FRAME === $request->headers->get('Turbo-Frame');
    }
}
