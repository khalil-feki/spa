<?php

namespace App\Entity;

use App\Repository\RealisationRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: RealisationRepository::class)]
class Realisation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;
    #[ORM\Column(length: 160)] private string $title = '';
    #[ORM\Column(length: 255)] private string $stillImage = '';
    #[ORM\Column(length: 255, nullable: true)] private ?string $video = null;
    #[ORM\Column(length: 255)] private string $instagramUrl = '';
    #[ORM\Column(length: 10)] private string $type = 'image';
    #[ORM\Column(type: 'boolean')] private bool $published = true;
    #[ORM\Column] private int $sortOrder = 0;

    public function getId(): ?int { return $this->id; }
    public function getTitle(): string { return $this->title; }
    public function setTitle(string $title): static { $this->title = $title; return $this; }
    public function getStillImage(): string { return $this->stillImage; }
    public function setStillImage(string $stillImage): static { $this->stillImage = $stillImage; return $this; }
    public function getVideo(): ?string { return $this->video; }
    public function setVideo(?string $video): static { $this->video = $video; return $this; }
    public function getInstagramUrl(): string { return $this->instagramUrl; }
    public function setInstagramUrl(string $instagramUrl): static { $this->instagramUrl = $instagramUrl; return $this; }
    public function getType(): string { return $this->type; }
    public function setType(string $type): static { $this->type = $type; return $this; }
    public function isPublished(): bool { return $this->published; }
    public function setPublished(bool $published): static { $this->published = $published; return $this; }
    public function getSortOrder(): int { return $this->sortOrder; }
    public function setSortOrder(int $sortOrder): static { $this->sortOrder = $sortOrder; return $this; }
}
