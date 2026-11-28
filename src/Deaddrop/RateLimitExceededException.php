<?php

namespace App\Deaddrop;

final class RateLimitExceededException extends \RuntimeException
{
    public function __construct(public readonly ?\DateTimeImmutable $retryAfter = null)
    {
        parent::__construct('Too many requests, please slow down.');
    }
}
