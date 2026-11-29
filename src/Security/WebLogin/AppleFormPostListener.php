<?php

namespace App\Security\WebLogin;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Apple posts its answer to the callback ("form_post", required to get the email and the name). That POST comes
 * from appleid.apple.com, so the browser leaves out the "SameSite=Lax" session cookie, where the login attempt is.
 * Sent back as a GET to the same URL, it is a top-level navigation, which carries the cookie, and Symfony reads
 * the answer from the query string like for Google.
 */
#[AsEventListener(event: KernelEvents::REQUEST, priority: 16)]
final readonly class AppleFormPostListener
{
    public const string CALLBACK_PATH = '/login/apple/callback';

    public function __invoke(RequestEvent $event): void
    {
        $request = $event->getRequest();
        if (!$event->isMainRequest() || !$request->isMethod('POST') || self::CALLBACK_PATH !== $request->getPathInfo()) {
            return;
        }

        $params = array_filter([
            'code' => $request->request->getString('code'),
            'state' => $request->request->getString('state'),
            'error' => $request->request->getString('error'),
            // the name, which Apple sends only the first time, as JSON
            'user' => $request->request->getString('user'),
        ], static fn (string $value): bool => '' !== $value);

        $event->setResponse(new RedirectResponse($request->getUriForPath(self::CALLBACK_PATH).'?'.http_build_query($params), Response::HTTP_SEE_OTHER));
    }
}
