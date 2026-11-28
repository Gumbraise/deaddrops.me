<?php

namespace App\Billing;

use Symfony\Component\Validator\Constraints as Assert;

final class DeaddropPriceInput
{
    /** Null makes the drop free again. */
    #[Assert\Range(min: Catalog::MIN_DROP_PRICE, max: Catalog::MAX_DROP_PRICE, notInRangeMessage: 'A paid drop costs between {{ min }} and {{ max }} tokens.')]
    public ?int $tokenPrice = null;
}
