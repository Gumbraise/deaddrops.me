<?php

namespace App\Security\SocialLogin;

use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\User\AttributesBasedUserProviderInterface;
use Symfony\Component\Security\Core\User\OidcUser;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * The user of the "social_login" firewall: the identity the verified ID token describes, not an account yet.
 * App\State\Auth\SocialLoginProcessor finds or creates the account and issues the API token.
 *
 * @implements AttributesBasedUserProviderInterface<OidcUser>
 */
final readonly class SocialIdentityUserProvider implements AttributesBasedUserProviderInterface
{
    /**
     * @param array<string, mixed> $attributes the claims of the ID token
     */
    public function loadUserByIdentifier(string $identifier, array $attributes = []): UserInterface
    {
        // the roles are ours to give, never the provider's
        unset($attributes['roles']);

        return OidcUser::fromClaims(['user_identifier' => $identifier] + $attributes);
    }

    public function refreshUser(UserInterface $user): UserInterface
    {
        // the firewall is stateless: there is never a user to refresh
        throw new UnsupportedUserException(\sprintf('Instances of "%s" are not refreshed.', $user::class));
    }

    public function supportsClass(string $class): bool
    {
        return OidcUser::class === $class || is_subclass_of($class, OidcUser::class);
    }
}
