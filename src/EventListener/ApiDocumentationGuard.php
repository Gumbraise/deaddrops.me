<?php

namespace App\EventListener;

use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * The documentation of the API is for administrators: anyone else gets a 404, as if it did not exist.
 * The Swagger UI that API Platform also shows elsewhere is handled by App\State\AdminSwaggerUiProvider.
 */
#[AsEventListener(event: KernelEvents::REQUEST, priority: 7)] // right after the firewall (8), which knows the user
final readonly class ApiDocumentationGuard
{
    private const array ROUTES = ['api_doc', 'api_entrypoint', 'api_jsonld_context', 'api_genid'];

    public function __construct(
        private Security $security,
    ) {
    }

    public function __invoke(RequestEvent $event): void
    {
        if (\in_array($event->getRequest()->attributes->get('_route'), self::ROUTES, true) && !$this->security->isGranted('ROLE_ADMIN')) {
            throw new NotFoundHttpException();
        }
    }
}
