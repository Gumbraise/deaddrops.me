<?php

namespace App\Moderation;

use App\Enum\FlagReason;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Why a logbook entry is reported.
 */
final class FlagInput
{
    #[Assert\NotNull(message: 'Choose a reason.')]
    public ?FlagReason $reason = null;

    #[Assert\Length(max: 500)]
    public ?string $comment = null;
}
