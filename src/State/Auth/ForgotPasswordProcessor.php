<?php

namespace App\State\Auth;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Auth\AccountManager;
use App\Auth\Input\EmailInput;

/**
 * @implements ProcessorInterface<EmailInput, null>
 */
final readonly class ForgotPasswordProcessor implements ProcessorInterface
{
    public function __construct(
        private AccountManager $accountManager,
        private AccountRecoveryThrottle $throttle,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): null
    {
        if ($this->throttle->allow($data->email)) {
            $this->accountManager->requestPasswordReset($data->email);
        }

        return null;
    }
}
