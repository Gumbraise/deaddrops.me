<?php

namespace App\ApiResource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use App\Billing\TokenTransactionType;
use App\State\Billing\TokenTransactionProvider;

/**
 * A movement on the token balance of the user: a pack bought, the monthly tokens, a drop unlocked or sold.
 */
#[ApiResource(
    shortName: 'TokenTransaction',
    operations: [
        new GetCollection(
            uriTemplate: '/me/tokens',
            description: 'The latest movements of the token balance, newest first.',
            paginationEnabled: false,
            security: 'is_granted("ROLE_USER")',
            provider: TokenTransactionProvider::class,
        ),
    ],
)]
final readonly class TokenTransactionView
{
    public function __construct(
        #[ApiProperty(identifier: true)]
        public int $id,
        #[ApiProperty(description: 'Positive for tokens received, negative for tokens spent.')]
        public int $amount,
        public TokenTransactionType $type,
        #[ApiProperty(description: 'The drop unlocked or sold.')]
        public ?int $deaddropId,
        public ?string $deaddropName,
        public \DateTimeImmutable $createdAt,
    ) {
    }
}
