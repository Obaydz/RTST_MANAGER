<?php

namespace App\Entity;

use App\Repository\RestaurantRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: RestaurantRepository::class)]
class Restaurant
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 50)]
    private ?string $name = null;

    #[ORM\Column(length: 100)]
    private ?string $adress = null;

    #[ORM\Column(length: 30)]
    private ?string $phone = null;

    /**
     * @var Collection<int, Menu>
     */
    #[ORM\OneToMany(targetEntity: Menu::class, mappedBy: 'restaurant', orphanRemoval: true)]
    private Collection $menus;

    /**
     * @var Collection<int, Employer>
     */
    #[ORM\OneToMany(targetEntity: Employer::class, mappedBy: 'restaurant', orphanRemoval: true)]
    private Collection $employers;

    /**
     * @var Collection<int, RestaurantOrder>
     */
    #[ORM\OneToMany(targetEntity: RestaurantOrder::class, mappedBy: 'restaurant', orphanRemoval: true)]
    private Collection $restaurantOrders;

    public function __construct()
    {
        $this->menus = new ArrayCollection();
        $this->employers = new ArrayCollection();
        $this->restaurantOrders = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getAdress(): ?string
    {
        return $this->adress;
    }

    public function setAdress(string $adress): static
    {
        $this->adress = $adress;

        return $this;
    }

    public function getPhone(): ?string
    {
        return $this->phone;
    }

    public function setPhone(string $phone): static
    {
        $this->phone = $phone;

        return $this;
    }

    /**
     * @return Collection<int, Menu>
     */
    public function getMenus(): Collection
    {
        return $this->menus;
    }

    public function addMenu(Menu $menu): static
    {
        if (!$this->menus->contains($menu)) {
            $this->menus->add($menu);
            $menu->setRestaurant($this);
        }

        return $this;
    }

    public function removeMenu(Menu $menu): static
    {
        if ($this->menus->removeElement($menu)) {
            // set the owning side to null (unless already changed)
            if ($menu->getRestaurant() === $this) {
                $menu->setRestaurant(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Employer>
     */
    public function getEmployers(): Collection
    {
        return $this->employers;
    }

    public function addEmployer(Employer $employer): static
    {
        if (!$this->employers->contains($employer)) {
            $this->employers->add($employer);
            $employer->setRestaurant($this);
        }

        return $this;
    }

    public function removeEmployer(Employer $employer): static
    {
        if ($this->employers->removeElement($employer)) {
            // set the owning side to null (unless already changed)
            if ($employer->getRestaurant() === $this) {
                $employer->setRestaurant(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, RestaurantOrder>
     */
    public function getRestaurantOrders(): Collection
    {
        return $this->restaurantOrders;
    }

    public function addRestaurantOrder(RestaurantOrder $restaurantOrder): static
    {
        if (!$this->restaurantOrders->contains($restaurantOrder)) {
            $this->restaurantOrders->add($restaurantOrder);
            $restaurantOrder->setRestaurant($this);
        }

        return $this;
    }

    public function removeRestaurantOrder(RestaurantOrder $restaurantOrder): static
    {
        if ($this->restaurantOrders->removeElement($restaurantOrder)) {
            // set the owning side to null (unless already changed)
            if ($restaurantOrder->getRestaurant() === $this) {
                $restaurantOrder->setRestaurant(null);
            }
        }

        return $this;
    }
}
