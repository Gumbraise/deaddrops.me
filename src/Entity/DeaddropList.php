<?php

namespace App\Entity;

use App\Repository\DeaddropListRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/**
 * A list of drops a subscriber keeps to find them again ("Weekend in Berlin", "To find"...). Premium.
 */
#[ORM\Entity(repositoryClass: DeaddropListRepository::class)]
#[ORM\Index(name: 'idx_deaddrop_list_owner', fields: ['owner'])]
class DeaddropList
{
    public const int NAME_MAX_LENGTH = 60;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private User $owner;

    #[ORM\Column(length: self::NAME_MAX_LENGTH)]
    private string $name;

    /** @var Collection<int, DeaddropListItem> */
    #[ORM\OneToMany(targetEntity: DeaddropListItem::class, mappedBy: 'list', cascade: ['persist'], orphanRemoval: true)]
    private Collection $items;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column]
    private \DateTimeImmutable $updatedAt;

    public function __construct(User $owner, string $name)
    {
        $this->owner = $owner;
        $this->name = $name;
        $this->items = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = $this->createdAt;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getOwner(): User
    {
        return $this->owner;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function rename(string $name): static
    {
        $this->name = $name;
        $this->touch();

        return $this;
    }

    /**
     * @return Collection<int, DeaddropListItem>
     */
    public function getItems(): Collection
    {
        return $this->items;
    }

    public function has(Deaddrop $deaddrop): bool
    {
        return $this->items->exists(static fn (int $key, DeaddropListItem $item): bool => $item->getDeaddrop()->getId() === $deaddrop->getId());
    }

    /**
     * @return bool whether the drop was added (false when it was already in the list)
     */
    public function add(Deaddrop $deaddrop): bool
    {
        if ($this->has($deaddrop)) {
            return false;
        }

        $this->items->add(new DeaddropListItem($this, $deaddrop));
        $this->touch();

        return true;
    }

    public function remove(Deaddrop $deaddrop): void
    {
        foreach ($this->items as $item) {
            if ($item->getDeaddrop()->getId() === $deaddrop->getId()) {
                $this->items->removeElement($item);
                $this->touch();
            }
        }
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    private function touch(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }
}
