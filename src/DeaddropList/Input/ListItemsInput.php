<?php

namespace App\DeaddropList\Input;

use Symfony\Component\Validator\Constraints as Assert;

final class ListItemsInput
{
    /** As many as the map shows at once (see DeaddropSummary "in-view"). */
    public const int MAX = 200;

    /** @var list<int> */
    #[Assert\Count(min: 1, max: self::MAX)]
    #[Assert\All([new Assert\Type('integer'), new Assert\Positive()])]
    public array $deaddropIds = [];
}
