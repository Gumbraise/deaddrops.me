<?php

namespace App\Entity;

use App\Repository\AppUsageDayRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * How long a subscriber used the mobile app on a day, for their statistics. Premium only.
 */
#[ORM\Entity(repositoryClass: AppUsageDayRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_app_usage_day', fields: ['user', 'day'])]
class AppUsageDay
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private User $user;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    private \DateTimeImmutable $day;

    #[ORM\Column]
    private int $seconds = 0;

    public function __construct(User $user, \DateTimeImmutable $day)
    {
        $this->user = $user;
        $this->day = $day->setTime(0, 0);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function getDay(): \DateTimeImmutable
    {
        return $this->day;
    }

    public function getSeconds(): int
    {
        return $this->seconds;
    }

    public function add(int $seconds): void
    {
        // a day has 86 400 seconds: anything above is a client sending the same time twice
        $this->seconds = min(86400, $this->seconds + $seconds);
    }
}
