<?php

namespace App\Billing;

final class UnlockException extends \DomainException
{
    private bool $missingTokens = false;

    public function isMissingTokens(): bool
    {
        return $this->missingTokens;
    }

    public static function notForSale(): self
    {
        return new self('This drop is free.');
    }

    public static function ownDrop(): self
    {
        return new self('This is your drop.');
    }

    public static function notEnoughTokens(int $price, int $balance): self
    {
        $exception = new self(\sprintf('This drop costs %d tokens and you have %d.', $price, $balance));
        $exception->missingTokens = true;

        return $exception;
    }
}
