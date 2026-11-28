<?php

namespace App\Security;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\EntryPoint\AuthenticationEntryPointInterface;

/**
 * API calls get a 401 problem response, browsers are sent to the login page.
 */
final readonly class AuthenticationEntryPoint implements AuthenticationEntryPointInterface
{
    public function __construct(private UrlGeneratorInterface $urlGenerator)
    {
    }

    public function start(Request $request, ?AuthenticationException $authException = null): Response
    {
        if (str_starts_with($request->getPathInfo(), '/api')) {
            return new JsonResponse([
                'type' => 'https://tools.ietf.org/html/rfc2616#section-10',
                'title' => 'Unauthorized',
                'status' => Response::HTTP_UNAUTHORIZED,
                'detail' => 'You must be logged in.',
            ], Response::HTTP_UNAUTHORIZED, ['Content-Type' => 'application/problem+json']);
        }

        // Fragments loaded in the drawer must not redirect inside the frame.
        if ($request->headers->has('Turbo-Frame')) {
            return new RedirectResponse($this->urlGenerator->generate('app_login'), Response::HTTP_SEE_OTHER);
        }

        return new RedirectResponse($this->urlGenerator->generate('app_login'));
    }
}
