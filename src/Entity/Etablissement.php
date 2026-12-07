<?php

namespace App\Entity;

use App\Repository\EtablissementRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: EtablissementRepository::class)]
class Etablissement
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 120)] private string $name = '';
    #[ORM\Column(length: 255, nullable: true)] private ?string $address = null;
    #[ORM\Column(length: 80, nullable: true)] private ?string $phone = null;
    #[ORM\Column(length: 80, nullable: true)] private ?string $whatsapp = null;
    #[ORM\Column(length: 255, nullable: true)] private ?string $openingHoursText = null;
    #[ORM\Column(length: 255, nullable: true)] private ?string $image = null;
    #[ORM\Column(type: 'boolean')] private bool $active = true;
    #[ORM\Column] private int $sortOrder = 0;

    public function getId(): ?int { return $this->id; }
    public function getName(): string { return $this->name; }
    public function setName(string $name): static { $this->name = $name; return $this; }
    public function getAddress(): ?string { return $this->address; }
    public function setAddress(?string $address): static { $this->address = $address; return $this; }
    public function getPhone(): ?string { return $this->phone; }
    public function setPhone(?string $phone): static { $this->phone = $phone; return $this; }
    public function getWhatsapp(): ?string { return $this->whatsapp; }
    public function setWhatsapp(?string $whatsapp): static { $this->whatsapp = $whatsapp; return $this; }
    public function getOpeningHoursText(): ?string { return $this->openingHoursText; }
    public function setOpeningHoursText(?string $openingHoursText): static { $this->openingHoursText = $openingHoursText; return $this; }
    public function getImage(): ?string { return $this->image; }
    public function setImage(?string $image): static { $this->image = $image; return $this; }
    public function isActive(): bool { return $this->active; }
    public function setActive(bool $active): static { $this->active = $active; return $this; }
    public function getSortOrder(): int { return $this->sortOrder; }
    public function setSortOrder(int $sortOrder): static { $this->sortOrder = $sortOrder; return $this; }
    public function __toString(): string { return $this->name; }
}
