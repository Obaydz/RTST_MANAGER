<?php

namespace App\Entity;

use App\Repository\StockRequestRepository;
use Doctrine\ORM\Mapping as ORM;
use App\Entity\User;

#[ORM\Entity(repositoryClass: StockRequestRepository::class)]
class StockRequest
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: StockItem::class)]
    #[ORM\JoinColumn(nullable: false)]
    private ?StockItem $stockItem = null;

    #[ORM\Column(type: 'float')]
    private float $quantityRequested = 0.0;

    #[ORM\Column(length: 20)]
    private string $status = 'pending'; // pending, approved, rejected

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $chef = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }
    public function getStockItem(): ?StockItem { return $this->stockItem; }
    public function setStockItem(StockItem $stockItem): self { $this->stockItem = $stockItem; return $this; }
    public function getQuantityRequested(): float { return $this->quantityRequested; }
    public function setQuantityRequested(float $qty): self { $this->quantityRequested = $qty; return $this; }
    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): self { $this->status = $status; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getChef(): ?User { return $this->chef; }
    public function setChef(User $chef): self { $this->chef = $chef; return $this; }
}
?>
