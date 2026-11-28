<?php

namespace App\Controller;

use App\Map\MapFactory;
use App\Seo\Seo;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pages shown in the modal (<turbo-frame id="modal">) over the current page.
 *
 * Loaded in the modal, only the frame is rendered. Opened directly (shared link, email, page reload),
 * the map is rendered with the modal already open on top of it.
 * Every route of these pages has the "_modal" default (see ModalRedirectListener).
 */
abstract class ModalController extends AbstractController
{
    public const string FRAME = 'modal';

    public static function getSubscribedServices(): array
    {
        return parent::getSubscribedServices() + [MapFactory::class, Seo::class];
    }

    /**
     * @param array<string, mixed> $parameters
     * @param string               $title      title of the page when opened directly (these pages are not indexed)
     */
    protected function renderModal(Request $request, string $template, array $parameters = [], ?Response $response = null, string $title = 'deaddrops.me'): Response
    {
        $response ??= new Response();
        $content = $this->renderView($template, $parameters);

        if (self::FRAME !== $request->headers->get('Turbo-Frame')) {
            $content = $this->renderView('map/index.html.twig', [
                'map' => $this->container->get(MapFactory::class)->create(),
                'open_url' => null,
                'restore_view' => true,
                'modal_content' => $content,
                'meta' => $this->container->get(Seo::class)
                    ->page($title.' — deaddrops.me', Seo::DEFAULT_DESCRIPTION, (string) $request->attributes->get('_route'), $request->attributes->get('_route_params', []))
                    ->withoutIndexing(),
            ]);
        }

        $response->setContent($content);
        $response->setVary(['Turbo-Frame', 'Cookie']);

        return $response;
    }

    /**
     * Where to go once the user leaves the modal: the page they were on, sent by the modal controller.
     */
    protected function targetPath(Request $request): string
    {
        $target = $request->request->getString('_target_path');

        // Only local paths: never redirect to another site.
        return str_starts_with($target, '/') && !str_starts_with($target, '//') && !str_contains($target, '\\')
            ? $target
            : $this->generateUrl('app_home');
    }
}
