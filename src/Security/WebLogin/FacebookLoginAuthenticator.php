<?php

namespace App\Security\WebLogin;

use App\Auth\AccountManager;
use App\Auth\MissingEmailException;
use App\Auth\Social\FacebookAccessTokenVerifier;
use App\Auth\Social\InvalidSocialTokenException;
use App\Security\LoginNotifier;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;
use Symfony\Component\Security\Http\SecurityRequestAttributes;
use Symfony\Component\Security\Http\Util\TargetPathTrait;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Sign-in with Facebook on the website. Facebook offers no OpenID Connect code flow (no token endpoint), so this
 * is the OAuth 2 flow of the Graph API: the code is exchanged for an access token, which FacebookAccessTokenVerifier
 * checks (it must belong to our app) and reads the profile with, as for the mobile app.
 *
 * Started by App\Controller\SocialLoginController::facebook(), which keeps the "state" in the session.
 */
final class FacebookLoginAuthenticator extends AbstractAuthenticator
{
    use TargetPathTrait;

    public const string STATE_KEY = 'facebook_login.state';
    public const string GRAPH_VERSION = 'v21.0';

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly FacebookAccessTokenVerifier $verifier,
        private readonly AccountManager $accountManager,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly LoginNotifier $loginNotifier,
        #[Autowire('%env(FACEBOOK_APP_ID)%')]
        private readonly string $appId,
        #[Autowire('%env(FACEBOOK_APP_SECRET)%')]
        private readonly string $appSecret,
    ) {
    }

    public function supports(Request $request): bool
    {
        return $request->isMethod('GET') && 'app_login_facebook_callback' === $request->attributes->get('_route');
    }

    public function authenticate(Request $request): Passport
    {
        $session = $request->getSession();
        $expected = $session->get(self::STATE_KEY);
        // used once, whatever the outcome
        $session->remove(self::STATE_KEY);

        $state = $request->query->getString('state');
        if (!\is_string($expected) || '' === $state || !hash_equals($expected, $state)) {
            throw new CustomUserMessageAuthenticationException('This sign-in has expired. Please try again.');
        }
        if ('' !== $request->query->getString('error')) {
            throw new CustomUserMessageAuthenticationException('Facebook sign-in was cancelled.');
        }

        $code = $request->query->getString('code');
        if ('' === $code) {
            throw new CustomUserMessageAuthenticationException('This sign-in could not be verified. Please try again.');
        }

        try {
            $identity = $this->verifier->verify($this->accessToken($code));
        } catch (InvalidSocialTokenException $e) {
            throw new CustomUserMessageAuthenticationException('This sign-in could not be verified. Please try again.', [], 0, $e);
        }

        return new SelfValidatingPassport(new UserBadge('facebook:'.$identity->subject, function () use ($identity, $request) {
            try {
                [$user, $created] = $this->accountManager->fromSocialIdentity($identity);
            } catch (MissingEmailException $e) {
                throw new CustomUserMessageAuthenticationException($e->getMessage(), [], 0, $e);
            }

            // like a password login: the owner of an existing account hears about the new sign-in
            if (!$created) {
                $this->loginNotifier->notify($user, $request);
            }

            return $user;
        }));
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?Response
    {
        $session = $request->getSession();
        $target = $this->getTargetPath($session, $firewallName) ?? $this->urlGenerator->generate('app_home');
        $this->removeTargetPath($session, $firewallName);

        return new RedirectResponse($target);
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): ?Response
    {
        $request->getSession()->set(SecurityRequestAttributes::AUTHENTICATION_ERROR, $exception);

        return new RedirectResponse($this->urlGenerator->generate('app_login'));
    }

    /**
     * The URL Facebook sends the user back to: it must be listed in the "Valid OAuth Redirect URIs" of the app.
     */
    public function redirectUri(): string
    {
        return $this->urlGenerator->generate('app_login_facebook_callback', [], UrlGeneratorInterface::ABSOLUTE_URL);
    }

    public function authorizationUrl(SessionInterface $session): string
    {
        $state = bin2hex(random_bytes(16));
        $session->set(self::STATE_KEY, $state);

        return 'https://www.facebook.com/'.self::GRAPH_VERSION.'/dialog/oauth?'.http_build_query([
            'client_id' => $this->appId,
            'redirect_uri' => $this->redirectUri(),
            'state' => $state,
            'response_type' => 'code',
            'scope' => 'email,public_profile',
        ]);
    }

    private function accessToken(string $code): string
    {
        try {
            $data = $this->httpClient->request('GET', 'https://graph.facebook.com/'.self::GRAPH_VERSION.'/oauth/access_token', [
                'query' => [
                    'client_id' => $this->appId,
                    'client_secret' => $this->appSecret,
                    'redirect_uri' => $this->redirectUri(),
                    'code' => $code,
                ],
                'timeout' => 5,
            ])->toArray();
        } catch (ExceptionInterface $e) {
            throw new InvalidSocialTokenException('The Facebook code could not be exchanged.', 0, $e);
        }

        if (!\is_string($data['access_token'] ?? null) || '' === $data['access_token']) {
            throw new InvalidSocialTokenException('Facebook gave no access token.');
        }

        return $data['access_token'];
    }
}
