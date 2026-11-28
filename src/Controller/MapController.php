<?php

namespace App\Controller;

use App\Deaddrop\LocationPrecision;
use App\Map\MapFactory;
use App\Repository\DeaddropRepository;
use App\Security\DeaddropVoter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\UX\Map\Point;

final class MapController extends AbstractController
{
    public function __construct(private readonly MapFactory $mapFactory)
    {
    }

    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('map/index.html.twig', [
            'map' => $this->mapFactory->create(),
            'open_url' => null,
            'restore_view' => true,
        ]);
    }

    /**
     * Shareable link of a drop: the map, centered on the drop, with its drawer open.
     * (Inside the drawer, the same URL only renders the panel: see DeaddropController::show.)
     */
    public function deaddrop(int $id, DeaddropRepository $deaddropRepository): Response
    {
        $deaddrop = $deaddropRepository->find($id) ?? throw $this->createNotFoundException('This drop does not exist.');
        $precise = $this->isGranted(DeaddropVoter::VIEW_DETAILS);
        $lat = $precise ? $deaddrop->getLatitude() : LocationPrecision::approximate($deaddrop->getLatitude());
        $lng = $precise ? $deaddrop->getLongitude() : LocationPrecision::approximate($deaddrop->getLongitude());

        return $this->render('map/index.html.twig', [
            'map' => $this->mapFactory->create(new Point($lat, $lng), $precise ? 17 : 14),
            'open_url' => $this->generateUrl('app_deaddrop_show', ['id' => $id]),
            'selected_id' => $id,
            'restore_view' => false,
            'page_title' => $deaddrop->getName(),
        ]);
    }

    public function newDeaddrop(): Response
    {
        return $this->render('map/index.html.twig', [
            'map' => $this->mapFactory->create(),
            'open_url' => $this->generateUrl('app_deaddrop_new'),
            'restore_view' => true,
        ]);
    }
}
