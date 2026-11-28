<?php

namespace App\ApiResource;

use App\Enum\DeaddropStatus;
use Symfony\Component\Validator\Constraints as Assert;

final class ReportInput
{
    #[Assert\NotNull]
    public ?DeaddropStatus $status = null;

    #[Assert\Length(max: 1000)]
    public ?string $comment = null;
}
