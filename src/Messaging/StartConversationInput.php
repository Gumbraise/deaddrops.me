<?php

namespace App\Messaging;

use Symfony\Component\Validator\Constraints as Assert;

final class StartConversationInput
{
    #[Assert\NotBlank]
    #[Assert\Length(max: 32)]
    public string $username = '';
}
