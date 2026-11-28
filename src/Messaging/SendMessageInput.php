<?php

namespace App\Messaging;

use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\Validator\Constraints as Assert;

#[Assert\Expression('this.body or this.photo', message: 'Write a message or add a photo.')]
final class SendMessageInput
{
    #[Assert\Length(max: 4000)]
    public ?string $body = null;

    /** Multipart only. */
    #[Assert\Image(maxSize: '8M', mimeTypes: ['image/jpeg', 'image/png', 'image/webp', 'image/heic'], maxPixels: 40_000_000, detectCorrupted: true)]
    public ?File $photo = null;
}
