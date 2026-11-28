<?php

namespace App\Twig;

use Symfony\Component\Intl\Countries;
use Twig\Attribute\AsTwigFilter;

final class DeaddropExtension
{
    /**
     * 512 → "512 MB", 16384 → "16 GB", 1048576 → "1 TB".
     */
    #[AsTwigFilter('format_capacity')]
    public function formatCapacity(?int $megabytes): ?string
    {
        if (null === $megabytes) {
            return null;
        }

        foreach (['TB' => 1024 * 1024, 'GB' => 1024] as $unit => $factor) {
            if ($megabytes >= $factor) {
                $value = $megabytes / $factor;

                return rtrim(rtrim(number_format($value, $value < 10 ? 1 : 0, '.', ''), '0'), '.').' '.$unit;
            }
        }

        return $megabytes.' MB';
    }

    #[AsTwigFilter('country_label')]
    public function countryLabel(?string $code): ?string
    {
        if (null === $code || !Countries::exists($code)) {
            return $code;
        }

        return $this->flag($code).' '.Countries::getName($code, 'en');
    }

    #[AsTwigFilter('time_ago')]
    public function timeAgo(?\DateTimeInterface $date, ?\DateTimeInterface $now = null): ?string
    {
        if (null === $date) {
            return null;
        }

        $seconds = ($now ?? new \DateTimeImmutable())->getTimestamp() - $date->getTimestamp();
        if ($seconds < 60) {
            return 'just now';
        }

        foreach (['year' => 31_536_000, 'month' => 2_592_000, 'week' => 604_800, 'day' => 86_400, 'hour' => 3_600, 'minute' => 60] as $unit => $length) {
            $count = intdiv($seconds, $length);
            if ($count >= 1) {
                return \sprintf('%d %s%s ago', $count, $unit, 1 === $count ? '' : 's');
            }
        }

        return 'just now';
    }

    private function flag(string $code): string
    {
        return implode('', array_map(
            static fn (string $letter): string => mb_chr(0x1F1E6 + \ord($letter) - \ord('A')),
            str_split(strtoupper($code)),
        ));
    }
}
