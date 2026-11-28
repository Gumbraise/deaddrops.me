<?php

namespace App\State\Auth;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\ApiResource\AuthToken;
use App\Auth\AccountManager;
use App\Auth\Input\SocialLoginInput;
use App\Auth\MissingEmailException;
use App\Auth\Social\InvalidSocialTokenException;
use App\Auth\Social\SocialIdentity;
use App\Auth\Social\SocialTokenVerifier;
use App\Security\LoginNotifier;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/**
 * @implements ProcessorInterface<SocialLoginInput, AuthToken>
 */
final readonly class SocialLoginProcessor implements ProcessorInterface
{
    public function __construct(
        private SocialTokenVerifier $verifier,
        private AccountManager $accountManager,
        private AuthTokenFactory $tokenFactory,
        private LoginNotifier $loginNotifier,
        private RequestStack $requestStack,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): AuthToken
    {
        \assert(null !== $data->provider);

        try {
            $identity = $this->verifier->verify($data->provider, $data->token);
        } catch (InvalidSocialTokenException $e) {
            throw new UnauthorizedHttpException('Bearer', $e->getMessage(), $e);
        }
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
}
