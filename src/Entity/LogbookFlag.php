<?php

namespace App\Entity;

use App\Enum\FlagReason;
use App\Repository\LogbookFlagRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * A member reporting a logbook entry to the moderators.
 */
#[ORM\Entity(repositoryClass: LogbookFlagRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_logbook_flag', fields: ['entry', 'reporter'])]
class LogbookFlag
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        private DeaddropReport $entry,
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        private User $reporter,
        #[ORM\Column(length: 20, enumType: FlagReason::class)]
        private FlagReason $reason,
        #[ORM\Column(type: Types::TEXT, nullable: true)]
        private ?string $comment = null,
    ) {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEntry(): DeaddropReport
    {
        return $this->entry;
    }

    public function getReporter(): User
    {
        return $this->reporter;
    }

    public function getReason(): FlagReason
    {
        return $this->reason;
    }

    public function getComment(): ?string
    {
        return $this->comment;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
