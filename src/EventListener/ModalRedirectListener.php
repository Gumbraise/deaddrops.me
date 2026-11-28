<?php

namespace App\EventListener;

use App\Controller\ModalController;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\Routing\Exception\ExceptionInterface as RoutingException;
use Symfony\Component\Routing\RouterInterface;

/**
 * A form submitted in the modal that redirects out of it (successful login, registration...) must leave the modal:
 * the redirect becomes a Turbo Stream that makes the browser visit the target page.
 * Redirects to another modal page (failed login, "check your inbox"...) stay in the modal.
 */
#[AsEventListener(priority: -10)]
final readonly class ModalRedirectListener
{
    public function __construct(private RouterInterface $router)
    {
    }

    public function __invoke(ResponseEvent $event): void
    {
        $request = $event->getRequest();
        $response = $event->getResponse();

        if (!$event->isMainRequest()
            || !$response instanceof RedirectResponse
            || ModalController::FRAME !== $request->headers->get('Turbo-Frame')
            || !str_contains((string) $request->headers->get('Accept'), 'text/vnd.turbo-stream.html')
            || $this->isModalPage($response->getTargetUrl())
        ) {
            return;
        }

        $stream = \sprintf('<turbo-stream action="redirect" url="%s"></turbo-stream>', htmlspecialchars($response->getTargetUrl(), \ENT_QUOTES));
        $replacement = new Response($stream, Response::HTTP_OK, ['Content-Type' => 'text/vnd.turbo-stream.html']);
        foreach ($response->headers->getCookies() as $cookie) {
            $replacement->headers->setCookie($cookie);
        }

        $event->setResponse($replacement);
    }

    private function isModalPage(string $url): bool
    {
        $path = parse_url($url, \PHP_URL_PATH);
        if (!\is_string($path)) {
            return false;
        }

        $context = $this->router->getContext();
        $method = $context->getMethod();
        $context->setMethod('GET');
        try {
            return true === ($this->router->match($path)['_modal'] ?? false);
        } catch (RoutingException) {
            return false;
        } finally {
            $context->setMethod($method);
        }
    }
}
