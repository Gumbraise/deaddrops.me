<?php

namespace App\Auth\Input;

use App\Auth\Social\SocialProvider;
use Symfony\Component\Validator\Constraints as Assert;

final class SocialLoginInput
{
    #[Assert\NotNull]
    public ?SocialProvider $provider = null;

    /** The ID token (Apple, Google, Facebook Limited Login) or the access token (Facebook). */
    #[Assert\NotBlank]
    #[Assert\Length(max: 8192)]
    public string $token = '';

    /** The name the provider gave the app, used to suggest a username. Apple only gives it once, to the app. */
    #[Assert\Length(max: 100)]
    public ?string $name = null;

    #[Assert\Length(max: 100)]
    public string $device = '';
}
