<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Sign in with Apple on Android: Apple's web page posts the result here ("form_post"), and this hands it to the app
 * through its URL scheme. Nothing is trusted here: the app checks the state and the API verifies the token.
 */
final class AppleCallbackController extends AbstractController
{
    public const string APP_REDIRECT = 'deaddrops://auth/apple';

    #[Route('/auth/apple/callback', name: 'app_apple_callback', methods: ['POST'])]
    public function __invoke(Request $request): RedirectResponse
    {
        $params = array_filter([
            'id_token' => $request->request->getString('id_token'),
            'state' => $request->request->getString('state'),
            'error' => $request->request->getString('error'),
            // Apple sends the name only the first time, as JSON
            'name' => $this->name($request->request->getString('user')),
        ], static fn (string $value): bool => '' !== $value);

        // In the fragment: it never reaches a server
        return new RedirectResponse(self::APP_REDIRECT.'#'.http_build_query($params), Response::HTTP_SEE_OTHER);
    }

    private function name(string $user): string
    {
        $data = json_decode($user, true);
        if (!\is_array($data) || !\is_array($data['name'] ?? null)) {
            return '';
        }

        return trim(\sprintf('%s %s', $data['name']['firstName'] ?? '', $data['name']['lastName'] ?? ''));
    }
}
