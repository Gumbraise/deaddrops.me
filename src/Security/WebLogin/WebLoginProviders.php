<?php

namespace App\Security\WebLogin;

use App\Auth\Social\SocialProvider;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * The providers offered on the login and sign-up pages of the website: those whose settings are all filled in.
 */
final readonly class WebLoginProviders
{
    public function __construct(
        #[Autowire('%env(GOOGLE_WEB_CLIENT_ID)%')]
        private string $googleClientId,
        #[Autowire('%env(GOOGLE_WEB_CLIENT_SECRET)%')]
        private string $googleClientSecret,
        #[Autowire('%env(APPLE_SERVICES_ID)%')]
        private string $appleServicesId,
        #[Autowire('%env(APPLE_TEAM_ID)%')]
        private string $appleTeamId,
        #[Autowire('%env(APPLE_KEY_ID)%')]
        private string $appleKeyId,
        #[Autowire('%env(APPLE_PRIVATE_KEY)%')]
        private string $applePrivateKey,
        #[Autowire('%env(FACEBOOK_APP_ID)%')]
        private string $facebookAppId,
        #[Autowire('%env(FACEBOOK_APP_SECRET)%')]
        private string $facebookAppSecret,
    ) {
    }

    /**
     * @return list<SocialProvider> in the order of the buttons
     */
    public function enabled(): array
    {
        return array_values(array_filter(
            [SocialProvider::Apple, SocialProvider::Facebook, SocialProvider::Google],
            $this->isEnabled(...),
        ));
    }

    /**
     * The route starting the sign-in: those of Google and Apple are declared by the "oidc_login" of their firewall.
     */
    public function startRoute(SocialProvider $provider): string
    {
        return match ($provider) {
            SocialProvider::Apple => '_oidc_login_start_apple_login',
            SocialProvider::Google => '_oidc_login_start_google_login',
            SocialProvider::Facebook => 'app_login_facebook',
        };
    }

    public function isEnabled(SocialProvider $provider): bool
    {
        $settings = match ($provider) {
            SocialProvider::Apple => [$this->appleServicesId, $this->appleTeamId, $this->appleKeyId, $this->applePrivateKey],
            SocialProvider::Google => [$this->googleClientId, $this->googleClientSecret],
            SocialProvider::Facebook => [$this->facebookAppId, $this->facebookAppSecret],
        };

        return !\in_array('', array_map('trim', $settings), true);
    }
}
