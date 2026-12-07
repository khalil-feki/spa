<?php

namespace App\Entity;

use App\Repository\ServiceRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ServiceRepository::class)]
class Service
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)] private ?ServiceCategory $category = null;
    #[ORM\Column(length: 160)] private string $name = '';
    #[ORM\Column(type: 'text', nullable: true)] private ?string $description = null;
    #[ORM\Column(type: 'decimal', precision: 10, scale: 3)] private string $price = '0.000';
    #[ORM\Column] private int $durationMinutes = 60;
    #[ORM\Column(length: 255, nullable: true)] private ?string $image = null;
    #[ORM\Column(type: 'boolean')] private bool $active = true;

    public function getId(): ?int { return $this->id; }
    public function getCategory(): ?ServiceCategory { return $this->category; }
    public function setCategory(?ServiceCategory $category): static { $this->category = $category; return $this; }
    public function getName(): string { return $this->name; }
    public function setName(string $name): static { $this->name = $name; return $this; }
    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $description): static { $this->description = $description; return $this; }
    public function getPrice(): string { return $this->price; }
    public function setPrice(string $price): static { $this->price = $price; return $this; }
    public function getDurationMinutes(): int { return $this->durationMinutes; }
    public function setDurationMinutes(int $durationMinutes): static { $this->durationMinutes = $durationMinutes; return $this; }
    public function getImage(): ?string { return $this->image; }
    public function setImage(?string $image): static { $this->image = $image; return $this; }
    public function isActive(): bool { return $this->active; }
    public function setActive(bool $active): static { $this->active = $active; return $this; }
    public function __toString(): string { return $this->name; }
}
