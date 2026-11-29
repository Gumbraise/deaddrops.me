<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

/**
 * A drop in a list.
 */
#[ORM\Entity]
#[ORM\UniqueConstraint(name: 'uniq_deaddrop_list_item', fields: ['list', 'deaddrop'])]
class DeaddropListItem
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'items')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private DeaddropList $list;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Deaddrop $deaddrop;

    #[ORM\Column]
    private \DateTimeImmutable $addedAt;

    public function __construct(DeaddropList $list, Deaddrop $deaddrop)
    {
        $this->list = $list;
        $this->deaddrop = $deaddrop;
        $this->addedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getList(): DeaddropList
    {
        return $this->list;
    }

    public function getDeaddrop(): Deaddrop
    {
        return $this->deaddrop;
    }

    public function getAddedAt(): \DateTimeImmutable
    {
        return $this->addedAt;
    }
}
