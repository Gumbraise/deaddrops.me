<?php

namespace App\Security\SocialLogin;

use App\Auth\Social\SocialProvider;
use Symfony\Component\HttpFoundation\Exception\JsonException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Http\AccessToken\AccessTokenExtractorInterface;

/**
 * Reads the ID token the app sends to POST /api/auth/social as {"provider": "...", "token": "..."}.
 *
 * Only OpenID Connect ID tokens are for the authenticator: a Facebook Graph access token (Facebook sign-in
 * outside iOS) is not a JWT, so it is left to App\State\Auth\SocialLoginProcessor, which checks it with Facebook.
 */
final readonly class SocialLoginTokenExtractor implements AccessTokenExtractorInterface
{
    public function extractAccessToken(Request $request): ?string
    {
        try {
            $payload = $request->getPayload()->all();
        } catch (JsonException) {
            return null;
        }

        $token = $payload['token'] ?? null;
        $provider = \is_string($payload['provider'] ?? null) ? SocialProvider::tryFrom($payload['provider']) : null;
        if (!\is_string($token) || '' === $token || null === $provider) {
            return null;
        }

        if (SocialProvider::Facebook === $provider && 2 !== substr_count($token, '.')) {
            return null;
        }

        return $token;
    }
}
