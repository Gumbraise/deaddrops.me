<?php

namespace App\State\Auth;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Security\ApiTokenIssuer;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * @implements ProcessorInterface<null, null>
 */
final readonly class LogoutProcessor implements ProcessorInterface
{
    public function __construct(
        private ApiTokenIssuer $issuer,
        private RequestStack $requestStack,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): null
    {
        $header = (string) $this->requestStack->getMainRequest()?->headers->get('Authorization');
        if (str_starts_with($header, 'Bearer ')) {
            $this->issuer->revoke(substr($header, 7));
        }

        return null;
    }
}
