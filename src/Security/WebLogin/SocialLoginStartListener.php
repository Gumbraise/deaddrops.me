<?php

namespace App\Security\WebLogin;

use App\Auth\Social\SocialProvider;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Http\Util\TargetPathTrait;

/**
 * When a sign-in with a provider starts (the buttons of the login and sign-up modal), remembers the page the
 * user was on, so that the firewall finishing the sign-in sends them back there. Also hides the providers that
 * are not configured.
 */
#[AsEventListener(event: KernelEvents::REQUEST, priority: 16)]
final class SocialLoginStartListener
{
    use TargetPathTrait;

    /** start path => [provider, firewall that finishes the sign-in] */
    private const array START_PATHS = [
        '/login/apple' => [SocialProvider::Apple, 'apple_login'],
        '/login/google' => [SocialProvider::Google, 'google_login'],
        '/login/facebook' => [SocialProvider::Facebook, 'main'],
    ];

    public function __construct(
        private readonly WebLoginProviders $providers,
    ) {
    }

    public function __invoke(RequestEvent $event): void
    {
        $request = $event->getRequest();
        [$provider, $firewall] = self::START_PATHS[$request->getPathInfo()] ?? [null, null];
        if (!$event->isMainRequest() || null === $provider || !$request->isMethod('GET')) {
            return;
        }

        if (!$this->providers->isEnabled($provider)) {
            throw new NotFoundHttpException(\sprintf('%s sign-in is not configured.', $provider->label()));
        }

        $target = $request->query->getString('_target_path');
        // only local paths: never send the user to another site
        if (str_starts_with($target, '/') && !str_starts_with($target, '//') && !str_contains($target, '\\')) {
            $this->saveTargetPath($request->getSession(), $firewall, $target);
        }
    }
}
