<?php

namespace App\State\Auth;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\ApiResource\AuthToken;
use App\Auth\AccountManager;
use App\Auth\Input\SocialLoginInput;
use App\Auth\MissingEmailException;
use App\Auth\Social\FacebookAccessTokenVerifier;
use App\Auth\Social\InvalidSocialTokenException;
use App\Auth\Social\SocialIdentity;
use App\Auth\Social\SocialProvider;
use App\Security\LoginNotifier;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\Security\Core\User\OidcUser;

/**
 * Signs in with Apple, Google or Facebook: finds or creates the account, then issues an API token.
 *
 * The ID tokens (Apple, Google, Facebook Limited Login) were verified by the "social_login" firewall,
 * which leaves their identity as the user of the request. A Facebook Graph access token is checked here.
 *
 * @implements ProcessorInterface<SocialLoginInput, AuthToken>
 */
final readonly class SocialLoginProcessor implements ProcessorInterface
{
    public function __construct(
        private Security $security,
        private FacebookAccessTokenVerifier $facebookVerifier,
        private AccountManager $accountManager,
        private AuthTokenFactory $tokenFactory,
        private LoginNotifier $loginNotifier,
        private RequestStack $requestStack,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): AuthToken
    {
        \assert(null !== $data->provider);

        $identity = $this->identity($data->provider, $data->token);
        if (null === $identity->name && null !== $data->name && '' !== trim($data->name)) {
            $identity = new SocialIdentity($identity->provider, $identity->subject, $identity->email, $identity->emailVerified, trim($data->name));
        }

        try {
            [$user, $created] = $this->accountManager->fromSocialIdentity($identity);
        } catch (MissingEmailException $e) {
            throw new UnprocessableEntityHttpException($e->getMessage(), $e);
        }

        if (!$created) {
            $this->loginNotifier->notify($user, $this->requestStack->getMainRequest() ?? throw new \LogicException('No request.'));
        }

        return $this->tokenFactory->create($user, $data->device, $created);
    }

    private function identity(SocialProvider $provider, string $token): SocialIdentity
    {
        $user = $this->security->getUser();
        if ($user instanceof OidcUser) {
            $issuer = $user->getAdditionalClaims()['iss'] ?? null;
            // the firewall only accepts the issuers it knows, but the app must also have named the right one
            if (!\is_string($issuer) || $provider !== SocialProvider::fromIssuer($issuer)) {
                throw new UnauthorizedHttpException('Bearer', 'The token was issued by another provider.');
            }

            return new SocialIdentity(
                $provider,
                (string) $user->getSub(),
                $user->getEmail(),
                // Facebook Limited Login only shares a confirmed email, without the "email_verified" claim
                true === $user->getEmailVerified() || (SocialProvider::Facebook === $provider && null !== $user->getEmail()),
                $user->getName(),
            );
        }

        // An ID token never gets here: the firewall answered 401 when it did not verify
        if (SocialProvider::Facebook !== $provider) {
            throw new UnauthorizedHttpException('Bearer', 'Invalid token.');
        }

        try {
            return $this->facebookVerifier->verify($token);
        } catch (InvalidSocialTokenException $e) {
            throw new UnauthorizedHttpException('Bearer', $e->getMessage(), $e);
        }
    }
}
