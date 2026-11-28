<?php

namespace App\ApiResource;

use App\Enum\LogType;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * A new entry of the logbook of a drop.
 */
final class ReportInput
{
    #[Assert\NotNull(message: 'Tell what happened.')]
    #[Assert\Choice(callback: [LogType::class, 'writable'], message: 'Choose what happened.')]
    public ?LogType $type = null;

    #[Assert\Length(max: 1000)]
    #[Assert\When(
        expression: 'this.type === enum("App\\\\Enum\\\\LogType::Note")',
        constraints: [new Assert\NotBlank(message: 'Write a message for your note.', normalizer: 'trim')],
    )]
    public ?string $comment = null;
}
