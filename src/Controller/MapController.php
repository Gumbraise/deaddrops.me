<?php

namespace App\Controller;

use App\Map\MapFactory;
use App\Map\MapViewQuery;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\UX\Map\Point;

final class MapController extends AbstractController
{
    public function __construct(private readonly MapFactory $mapFactory)
    {
    }

    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function index(#[MapQueryString(validationFailedStatusCode: Response::HTTP_NOT_FOUND)] ?MapViewQuery $view = null): Response
    {
        $positioned = null !== $view && $view->hasPosition();

        return $this->render('map/index.html.twig', [
            'map' => $positioned
                ? $this->mapFactory->create(new Point((float) $view->lat, (float) $view->lng), $view->zoom ?? 12)
                : $this->mapFactory->create(),
            'open_url' => null,
            // A position in the URL wins over the last view stored in the browser
            'restore_view' => !$positioned,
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
