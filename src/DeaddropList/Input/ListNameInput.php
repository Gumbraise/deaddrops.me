<?php

namespace App\DeaddropList\Input;

use App\Entity\DeaddropList;
use Symfony\Component\Validator\Constraints as Assert;

final class ListNameInput
{
    #[Assert\NotBlank]
    #[Assert\Length(max: DeaddropList::NAME_MAX_LENGTH)]
    public string $name = '';

    /**
     * When creating: drops to put in the new list right away (e.g. those visible on the map).
     *
     * @var list<int>
     */
    #[Assert\Count(max: ListItemsInput::MAX)]
    #[Assert\All([new Assert\Type('integer'), new Assert\Positive()])]
    public array $deaddropIds = [];
}
