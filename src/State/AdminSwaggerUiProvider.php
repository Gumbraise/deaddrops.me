<?php

namespace App\State;

use ApiPlatform\Metadata\HttpOperation;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\AsDecorator;
use Symfony\Component\DependencyInjection\Attribute\AutowireDecorated;

/**
 * API Platform answers a browser with its Swagger UI, which holds the whole documentation, even on an error such as
 * an unknown URL under /api. Only administrators get it.
 *
 * @implements ProviderInterface<object>
 */
#[AsDecorator('api_platform.swagger_ui.provider')]
final readonly class AdminSwaggerUiProvider implements ProviderInterface
{
    /**
     * @param ProviderInterface<object> $inner
     */
    public function __construct(
        #[AutowireDecorated]
        private ProviderInterface $inner,
        private Security $security,
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): object|array|null
    {
        if ($operation instanceof HttpOperation && !$this->security->isGranted('ROLE_ADMIN')) {
            $operation = $operation->withExtraProperties(['_api_disable_swagger_provider' => true] + $operation->getExtraProperties());
        }

        return $this->inner->provide($operation, $uriVariables, $context);
    }
}
