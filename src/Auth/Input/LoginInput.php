<?php

namespace App\Auth\Input;

use Symfony\Component\Validator\Constraints as Assert;

final class LoginInput
{
    #[Assert\NotBlank]
    #[Assert\Length(max: 32)]
    public string $username = '';

    #[Assert\NotBlank]
    #[Assert\Length(max: 4096)]
    public string $password = '';

    #[Assert\Length(max: 100)]
    public string $device = '';
}
