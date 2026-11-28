<?php

namespace App\Auth\Input;

use Symfony\Component\Validator\Constraints as Assert;

final class EmailInput
{
    #[Assert\NotBlank]
    #[Assert\Email]
    #[Assert\Length(max: 180)]
    public string $email = '';
}
