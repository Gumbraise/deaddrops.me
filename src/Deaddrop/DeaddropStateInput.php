<?php

namespace App\Deaddrop;

use App\Enum\DeaddropState;
use Symfony\Component\Validator\Constraints as Assert;

final class DeaddropStateInput
{
    #[Assert\NotNull]
    #[Assert\Choice(choices: [DeaddropState::Published, DeaddropState::Unpublished], message: 'Publish or unpublish the drop.')]
    public ?DeaddropState $state = null;
}
