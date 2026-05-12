<?php

namespace App\Entity;

use App\Repository\StockOrderRepository;
use Doctrine\ORM\Mapping as ORM;
use App\Entity\User;

#[ORM\Entity(repositoryClass: StockOrderRepository::class)]
class StockOrder
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: StockItem::class)]
    #[ORM\JoinColumn(nullable: false)]
    private ?StockItem $stockItem = null;

    #[ORM\Column(type: 'float')]
    private float $quantity = 0.0;

    #[ORM\Column(length: 20)]
    private string $status = 'ordered'; // ordered, expected, received

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $orderedAt;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $expectedAt = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $manager = null;

    public function __construct()
    {
        $this->orderedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }
    public function getStockItem(): ?StockItem { return $this->stockItem; }
    public function setStockItem(StockItem $stockItem): self { $this->stockItem = $stockItem; return $this; }
    public function getQuantity(): float { return $this->quantity; }
    public function setQuantity(float $qty): self { $this->quantity = $qty; return $this; }
    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): self { $this->status = $status; return $this; }
    public function getOrderedAt(): \DateTimeImmutable { return $this->orderedAt; }
    public function getExpectedAt(): ?\DateTimeImmutable { return $this->expectedAt; }
    public function setExpectedAt(?\DateTimeImmutable $expectedAt): self { $this->expectedAt = $expectedAt; return $this; }
    public function getManager(): ?User { return $this->manager; }
    public function setManager(User $manager): self { $this->manager = $manager; return $this; }
}
?>
