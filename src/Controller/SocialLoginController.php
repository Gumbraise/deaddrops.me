<?php

namespace App\Controller;

use App\Security\WebLogin\FacebookLoginAuthenticator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Sign-in with Facebook on the website. Google and Apple are started and finished by the "oidc_login" of their
 * firewalls (/login/google, /login/apple), see config/packages/security.yaml. A provider that is not configured
 * answers 404 (App\Security\WebLogin\SocialLoginStartListener).
 */
final class SocialLoginController extends AbstractController
{
    #[Route('/login/facebook', name: 'app_login_facebook', methods: ['GET'])]
    public function facebook(Request $request, FacebookLoginAuthenticator $authenticator): RedirectResponse
    {
        return new RedirectResponse($authenticator->authorizationUrl($request->getSession()));
    }

    #[Route('/login/facebook/callback', name: 'app_login_facebook_callback', methods: ['GET'])]
    public function facebookCallback(): never
    {
        throw new \LogicException('Intercepted by App\Security\WebLogin\FacebookLoginAuthenticator.');
    }
}
