<?php

namespace App\Entity;

use App\Repository\LoyaltyAccountRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: LoyaltyAccountRepository::class)]
class LoyaltyAccount
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;
    #[ORM\OneToOne]
    #[ORM\JoinColumn(nullable: false, unique: true)] private ?User $user = null;
    #[ORM\Column] private int $balance = 0;

    public function getId(): ?int { return $this->id; }
    public function getUser(): ?User { return $this->user; }
    public function setUser(?User $user): static { $this->user = $user; return $this; }
    public function getBalance(): int { return $this->balance; }
    public function setBalance(int $balance): static { $this->balance = max(0, $balance); return $this; }
    public function __toString(): string { return (string) $this->user; }
}
