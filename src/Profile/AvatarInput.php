<?php

namespace App\Profile;

use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\Validator\Constraints as Assert;

final class AvatarInput
{
    #[Assert\NotNull(message: 'Choose a photo.')]
    #[Assert\Image(maxSize: '8M', mimeTypes: ['image/jpeg', 'image/png', 'image/webp', 'image/heic'], maxPixels: 40_000_000, detectCorrupted: true)]
    public ?File $file = null;
}
