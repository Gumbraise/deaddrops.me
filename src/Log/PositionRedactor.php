<?php

namespace App\Log;

use Monolog\Attribute\AsMonologProcessor;
use Monolog\LogRecord;

/**
 * Sorting by distance sends the position of the user in the query string, and the privacy policy promises it is never
 * logged: it is removed from the URLs of the logs. The access log of the web server does the same (Caddyfile).
 */
#[AsMonologProcessor]
final readonly class PositionRedactor
{
    private const string PATTERN = '/(?<=[?&])(lat|lng)=[^&#\s"\']*/';

    public function __invoke(LogRecord $record): LogRecord
    {
        return $record->with(message: $this->redact($record->message), context: $this->redact($record->context), extra: $this->redact($record->extra));
    }

    /**
     * @template T
     *
     * @param T $value
     *
     * @return T
     */
    private function redact(mixed $value): mixed
    {
        if (\is_array($value)) {
            return array_map($this->redact(...), $value);
        }

        return \is_string($value) ? (preg_replace(self::PATTERN, '$1=REDACTED', $value) ?? $value) : $value;
    }
}
