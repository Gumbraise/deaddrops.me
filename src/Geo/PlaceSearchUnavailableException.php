<?php

namespace App\Geo;

final class PlaceSearchUnavailableException extends \RuntimeException
{
    public function __construct(?\Throwable $previous = null)
    {
        parent::__construct('The place search is unavailable, please try again later.', 0, $previous);
    }
}
