<?php

namespace App\Push;

use Symfony\Component\Validator\Constraints as Assert;

final class DeviceInput
{
    /** The FCM registration token of the phone. */
    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    public string $token = '';

    #[Assert\NotNull]
    public ?PushPlatform $platform = PushPlatform::Ios;
}
