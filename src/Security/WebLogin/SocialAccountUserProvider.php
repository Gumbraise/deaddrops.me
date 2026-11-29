<?php

namespace App\Security\WebLogin;

use App\Auth\AccountManager;
use App\Auth\MissingEmailException;
use App\Auth\Social\SocialIdentity;
use App\Auth\Social\SocialProvider;
use App\Entity\User;
use App\Security\LoginNotifier;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\User\AttributesBasedUserProviderInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * The account behind a sign-in with Google or Apple on the website (oidc_login of the "google_login" and
 * "apple_login" firewalls): found by the provider's id, linked by a verified email, or created.
 *
 * @implements AttributesBasedUserProviderInterface<User>
 */
final readonly class SocialAccountUserProvider implements AttributesBasedUserProviderInterface
{
    public function __construct(
        private AccountManager $accountManager,
        private RequestStack $requestStack,
        private LoginNotifier $loginNotifier,
    ) {
    }

    /**
     * @param array<string, mixed> $attributes the claims of the verified ID token
     */
    public function loadUserByIdentifier(string $identifier, array $attributes = []): UserInterface
    {
        $provider = \is_string($attributes['iss'] ?? null) ? SocialProvider::fromIssuer($attributes['iss']) : null;
        if (null === $provider) {
            throw new CustomUserMessageAuthenticationException('This sign-in could not be verified. Please try again.');
        }

        $verified = $attributes['email_verified'] ?? false;
        $identity = new SocialIdentity(
            $provider,
            $identifier,
            \is_string($attributes['email'] ?? null) ? $attributes['email'] : null,
            // Apple sends a boolean or a "true" string
            true === $verified || 'true' === $verified,
            \is_string($attributes['name'] ?? null) ? $attributes['name'] : $this->appleName(),
        );

        try {
            [$user, $created] = $this->accountManager->fromSocialIdentity($identity);
        } catch (MissingEmailException $e) {
            throw new CustomUserMessageAuthenticationException($e->getMessage(), [], 0, $e);
        }

        // like a password login: the owner of an existing account hears about the new sign-in
        $request = $this->requestStack->getMainRequest();
        if (!$created && null !== $request) {
            $this->loginNotifier->notify($user, $request);
        }

        return $user;
    }

    public function refreshUser(UserInterface $user): UserInterface
    {
        // the session is refreshed by the provider of each firewall ("app_user_provider")
        throw new UnsupportedUserException(\sprintf('Instances of "%s" are refreshed by the entity provider.', $user::class));
    }

    public function supportsClass(string $class): bool
    {
        return User::class === $class;
    }

    /**
     * Apple only gives the name once, to the page it posts back to, which AppleFormPostListener forwards.
     */
    private function appleName(): ?string
    {
        $user = json_decode($this->requestStack->getMainRequest()?->query->getString('user') ?? '', true);
        if (!\is_array($user) || !\is_array($user['name'] ?? null)) {
            return null;
        }

        $name = trim(\sprintf('%s %s', $user['name']['firstName'] ?? '', $user['name']['lastName'] ?? ''));

        return '' === $name ? null : $name;
    }
}
