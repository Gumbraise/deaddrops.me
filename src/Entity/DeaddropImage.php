<?php

namespace App\Entity;

use App\Enum\ImageKind;
use App\Repository\DeaddropImageRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: DeaddropImageRepository::class)]
class DeaddropImage
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'images')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Deaddrop $deaddrop = null;

    #[ORM\Column(length: 20, enumType: ImageKind::class)]
    private ImageKind $kind;

    /** File name inside the private image storage. */
    #[ORM\Column(length: 64, unique: true)]
    private string $filename;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct(ImageKind $kind, string $filename)
    {
        $this->kind = $kind;
        $this->filename = $filename;
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDeaddrop(): ?Deaddrop
    {
        return $this->deaddrop;
    }

    public function setDeaddrop(?Deaddrop $deaddrop): static
    {
        $this->deaddrop = $deaddrop;

        return $this;
    }

    public function getKind(): ImageKind
    {
        return $this->kind;
    }

    public function getFilename(): string
    {
        return $this->filename;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
