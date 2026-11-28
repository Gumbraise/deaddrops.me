<?php

namespace App\State\Auth;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use ApiPlatform\Validator\Exception\ValidationException;
use App\ApiResource\AuthToken;
use App\Auth\AccountManager;
use App\Auth\Input\RegisterInput;
use App\Entity\User;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * @implements ProcessorInterface<RegisterInput, AuthToken>
 */
final readonly class RegisterProcessor implements ProcessorInterface
{
    public function __construct(
        private AccountManager $accountManager,
        private AuthTokenFactory $tokenFactory,
        private ValidatorInterface $validator,
        private RequestStack $requestStack,
        #[Target('registration')]
        private RateLimiterFactoryInterface $registrationLimiter,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): AuthToken
    {
        $user = (new User())
            ->setEmail($data->email)
            ->setUsername($data->username)
            ->setMarketingOptIn($data->marketingOptIn);

        // The input is valid; the account still needs a free username and email.
        $violations = $this->validator->validate($user);
        if (\count($violations) > 0) {
            throw new ValidationException($violations);
        }

        $ip = $this->requestStack->getMainRequest()?->getClientIp() ?? 'unknown';
        if (!$this->registrationLimiter->create($ip)->consume()->isAccepted()) {
            throw new TooManyRequestsHttpException(null, 'Too many accounts were created from your network. Please try again later.');
        }

        $this->accountManager->register($user, $data->password);

        return $this->tokenFactory->create($user, $data->device, created: true);
    }
}
