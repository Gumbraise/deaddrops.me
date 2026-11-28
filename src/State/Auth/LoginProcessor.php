<?php

namespace App\State\Auth;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\ApiResource\AuthToken;
use App\Auth\Input\LoginInput;
use App\Repository\UserRepository;
use App\Security\LoginNotifier;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;

/**
 * @implements ProcessorInterface<LoginInput, AuthToken>
 */
final readonly class LoginProcessor implements ProcessorInterface
{
    public function __construct(
        private UserRepository $userRepository,
        private UserPasswordHasherInterface $passwordHasher,
        private AuthTokenFactory $tokenFactory,
        private LoginNotifier $loginNotifier,
        private RequestStack $requestStack,
        #[Target('mobile_login')]
        private RateLimiterFactoryInterface $loginLimiter,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): AuthToken
    {
        $request = $this->requestStack->getMainRequest() ?? throw new \LogicException('No request.');
        // Same limit as the website: 5 failed attempts per 15 minutes, per username and IP.
        $limiter = $this->loginLimiter->create(mb_strtolower(trim($data->username)).'-'.$request->getClientIp());
        if (0 === $limiter->consume(0)->getRemainingTokens()) {
            throw new TooManyRequestsHttpException(null, 'Too many failed attempts. Please try again in a few minutes.');
        }

        $user = $this->userRepository->findOneByUsername($data->username);
        if (null === $user || !$this->passwordHasher->isPasswordValid($user, $data->password)) {
            $limiter->consume();

            throw new UnauthorizedHttpException('Bearer', 'Invalid username or password.');
        }

        $limiter->reset();
        if ($this->passwordHasher->needsRehash($user)) {
            $this->userRepository->upgradePassword($user, $this->passwordHasher->hashPassword($user, $data->password));
        }
        $this->loginNotifier->notify($user, $request);

        return $this->tokenFactory->create($user, $data->device);
    }
}
