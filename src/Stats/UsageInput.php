<?php

namespace App\Stats;

use Symfony\Component\Validator\Constraints as Assert;

final class UsageInput
{
    /** Time in use since the last report, in seconds: the app reports at least every hour. */
    #[Assert\Range(min: 1, max: 3600)]
    public int $seconds = 0;

    /** The local day of the use, "YYYY-MM-DD". Today on the server when omitted. */
    #[Assert\Date]
    public ?string $day = null;
}
