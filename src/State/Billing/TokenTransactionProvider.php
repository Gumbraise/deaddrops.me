<?php

namespace App\State\Billing;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\ApiResource\TokenTransactionView;
use App\Entity\TokenTransaction;
use App\Entity\User;
use App\Repository\TokenTransactionRepository;
use Symfony\Bundle\SecurityBundle\Security;

/**
 * @implements ProviderInterface<TokenTransactionView>
 */
final readonly class TokenTransactionProvider implements ProviderInterface
{
    public function __construct(
        private TokenTransactionRepository $transactionRepository,
        private Security $security,
    ) {
    }

    /**
     * @return list<TokenTransactionView>
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        $user = $this->security->getUser();
        \assert($user instanceof User);

        return array_map(
            static fn (TokenTransaction $transaction): TokenTransactionView => new TokenTransactionView(
                id: (int) $transaction->getId(),
                amount: $transaction->getAmount(),
                type: $transaction->getType(),
                deaddropId: $transaction->getDeaddrop()?->getId(),
                deaddropName: $transaction->getDeaddrop()?->getName(),
                createdAt: $transaction->getCreatedAt(),
            ),
            $this->transactionRepository->findLatestFor($user),
        );
    }
}
