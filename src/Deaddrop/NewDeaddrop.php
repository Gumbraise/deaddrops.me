<?php

namespace App\Deaddrop;

use App\Enum\DeaddropState;
use App\Enum\DropType;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Everything a user provides to add a drop, from the website form or the API.
 */
final class NewDeaddrop
{
    #[Assert\NotBlank]
    #[Assert\Length(max: 120)]
    public string $name = '';

    #[Assert\NotNull]
    public ?DropType $type = DropType::Usb;

    /** Capacity in megabytes. */
    #[Assert\Positive]
    #[Assert\LessThanOrEqual(100_000_000)]
    public ?int $sizeMb = null;

    #[Assert\NotNull(message: 'Pick the position of the drop on the map.')]
    #[Assert\Range(min: -90, max: 90)]
    public ?float $latitude = null;

    #[Assert\NotNull(message: 'Pick the position of the drop on the map.')]
    #[Assert\Range(min: -180, max: 180)]
    public ?float $longitude = null;

    #[Assert\Length(max: 255)]
    public ?string $address = null;

    #[Assert\Country]
    public ?string $countryCode = null;

    #[Assert\Length(max: 2000)]
    public ?string $about = null;

    /** Save as a draft to publish it later, or publish it right away. */
    #[Assert\Choice(choices: [DeaddropState::Draft, DeaddropState::Published], message: 'A new drop is a draft or published.')]
    public DeaddropState $state = DeaddropState::Published;
}
