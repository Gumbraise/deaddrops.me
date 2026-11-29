<?php

namespace App\Auth\Social;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Checks a Facebook Graph access token (Facebook sign-in outside iOS) and tells who the user is.
 * The ID tokens of Apple, Google and Facebook "Limited Login" are verified by the "social_login" firewall instead.
 */
final readonly class FacebookAccessTokenVerifier
{
    public function __construct(
        private HttpClientInterface $httpClient,
        #[Autowire('%env(FACEBOOK_APP_ID)%')]
        private string $facebookAppId,
    ) {
    }

    /**
     * @throws InvalidSocialTokenException
     */
    public function verify(string $token): SocialIdentity
    {
        if ('' === $this->facebookAppId) {
            throw new InvalidSocialTokenException('This sign-in method is not configured.');
        }

        try {
            // The token must belong to our app, or another app could sign its users in here.
            $app = $this->httpClient->request('GET', 'https://graph.facebook.com/v21.0/app', ['query' => ['access_token' => $token], 'timeout' => 5])->toArray();
            if (($app['id'] ?? null) !== $this->facebookAppId) {
                throw new InvalidSocialTokenException('The token was issued to another app.');
            }
            $me = $this->httpClient->request('GET', 'https://graph.facebook.com/v21.0/me', ['query' => ['fields' => 'id,name,email', 'access_token' => $token], 'timeout' => 5])->toArray();
        } catch (ExceptionInterface) {
            throw new InvalidSocialTokenException('Invalid Facebook token.');
        }

        if (!\is_string($me['id'] ?? null)) {
            throw new InvalidSocialTokenException('Invalid Facebook token.');
        }

        return new SocialIdentity(
            SocialProvider::Facebook,
            $me['id'],
            \is_string($me['email'] ?? null) ? $me['email'] : null,
            // Facebook only shares a confirmed email
            \is_string($me['email'] ?? null),
            \is_string($me['name'] ?? null) ? $me['name'] : null,
        );
    }
}
