<?php

namespace App\Security\SocialLogin;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\Authentication\AuthenticationFailureHandlerInterface;

/**
 * Answers a refused ID token like the rest of the API, as a problem document the app shows ("detail").
 * The reason stays in the logs: it would only help someone forging tokens.
 */
final readonly class SocialLoginFailureHandler implements AuthenticationFailureHandlerInterface
{
    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): Response
    {
        return new JsonResponse([
            'title' => 'An error occurred',
            'detail' => 'This sign-in could not be verified. Please try again.',
            'status' => Response::HTTP_UNAUTHORIZED,
        ], Response::HTTP_UNAUTHORIZED, ['Content-Type' => 'application/problem+json']);
    }
}
