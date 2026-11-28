<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\ApiResource\DeaddropView;
use App\Deaddrop\DeaddropManager;
use App\Deaddrop\NewDeaddrop;
use App\Entity\User;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/**
 * @implements ProcessorInterface<NewDeaddrop, DeaddropView>
 */
final readonly class CreateDeaddropProcessor implements ProcessorInterface
{
    public function __construct(
        private DeaddropManager $manager,
        private DeaddropViewFactory $viewFactory,
        private Security $security,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): DeaddropView
    {
        $user = $this->security->getUser();
        if (!$user instanceof User) {
            throw new AccessDeniedException();
        }

        return $this->viewFactory->create($this->manager->create($data, $user));
    }
}
