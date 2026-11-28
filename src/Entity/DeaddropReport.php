<?php

namespace App\Entity;

use App\Enum\DeaddropStatus;
use App\Enum\LogType;
use App\Repository\DeaddropReportRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * An entry of the logbook of a drop: someone found it, could not find it, saw it dead, or left a note.
 */
#[ORM\Entity(repositoryClass: DeaddropReportRepository::class)]
#[ORM\Index(name: 'idx_report_deaddrop_created', fields: ['deaddrop', 'createdAt'])]
class DeaddropReport
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Deaddrop $deaddrop;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?User $author;

    #[ORM\Column(length: 20, enumType: LogType::class)]
    private LogType $type;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $comment;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct(Deaddrop $deaddrop, LogType $type, ?User $author = null, ?string $comment = null, ?\DateTimeImmutable $createdAt = null)
    {
        $this->deaddrop = $deaddrop;
        $this->type = $type;
        $this->author = $author;
        $this->comment = $comment;
        $this->createdAt = $createdAt ?? new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDeaddrop(): Deaddrop
    {
        return $this->deaddrop;
    }

    public function getAuthor(): ?User
    {
        return $this->author;
    }

    public function getType(): LogType
    {
        return $this->type;
    }

    /**
     * The status this entry gave to the drop, null for a note.
     */
    public function getStatus(): ?DeaddropStatus
    {
        return $this->type->status();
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
