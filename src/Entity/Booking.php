<?php

namespace App\Entity;

use App\Repository\BookingRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: BookingRepository::class)]
#[ORM\Table(name: 'booking')]
class Booking
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)] private ?Etablissement $etablissement = null;
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)] private ?Service $service = null;
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true)] private ?User $client = null;
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true)] private ?User $employee = null;
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')] private ?Offer $offer = null;
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')] private ?PromoCode $promoCode = null;
    #[ORM\Column(type: 'decimal', precision: 10, scale: 3, nullable: true)] private ?string $priceAtBooking = null;
    #[ORM\Column(type: 'decimal', precision: 10, scale: 3, nullable: true)] private ?string $finalPrice = null;
    #[ORM\Column] private int $discountPercent = 0;
    #[ORM\Column(type: 'datetime_immutable', nullable: true)] private ?\DateTimeImmutable $loyaltyAwardedAt = null;
    #[ORM\Column(length: 120)] private string $guestName = '';
    #[ORM\Column(length: 30)] private string $guestPhone = '';
    #[ORM\Column(length: 180, nullable: true)] private ?string $guestEmail = null;
    #[ORM\Column(type: 'text', nullable: true)] private ?string $notes = null;
    #[ORM\Column(type: 'datetime_immutable')] private ?\DateTimeImmutable $slotStart = null;
    #[ORM\Column(type: 'datetime_immutable')] private ?\DateTimeImmutable $slotEnd = null;
    #[ORM\Column(length: 20)] private string $status = 'pending';
    #[ORM\Column(type: 'datetime_immutable')] private \DateTimeImmutable $createdAt;

    public function __construct() { $this->createdAt = new \DateTimeImmutable(); }
    public function getId(): ?int { return $this->id; }
    public function getEtablissement(): ?Etablissement { return $this->etablissement; }
    public function setEtablissement(?Etablissement $e): static { $this->etablissement = $e; return $this; }
    public function getService(): ?Service { return $this->service; }
    public function setService(?Service $s): static { $this->service = $s; return $this; }
    public function getClient(): ?User { return $this->client; }
    public function setClient(?User $c): static { $this->client = $c; return $this; }
    public function getEmployee(): ?User { return $this->employee; }
    public function setEmployee(?User $employee): static { $this->employee = $employee; return $this; }
    public function getOffer(): ?Offer { return $this->offer; }
    public function setOffer(?Offer $offer): static { $this->offer = $offer; return $this; }
    public function getPromoCode(): ?PromoCode { return $this->promoCode; }
    public function setPromoCode(?PromoCode $promoCode): static { $this->promoCode = $promoCode; return $this; }
    public function getPriceAtBooking(): ?string { return $this->priceAtBooking; }
    public function setPriceAtBooking(?string $price): static { $this->priceAtBooking = $price; return $this; }
    public function getFinalPrice(): ?string { return $this->finalPrice; }
    public function setFinalPrice(?string $price): static { $this->finalPrice = $price; return $this; }
    public function getDiscountPercent(): int { return $this->discountPercent; }
    public function setDiscountPercent(int $discountPercent): static { $this->discountPercent = $discountPercent; return $this; }
    public function getLoyaltyAwardedAt(): ?\DateTimeImmutable { return $this->loyaltyAwardedAt; }
    public function setLoyaltyAwardedAt(?\DateTimeImmutable $awardedAt): static { $this->loyaltyAwardedAt = $awardedAt; return $this; }
    public function getGuestName(): string { return $this->guestName; }
    public function setGuestName(string $v): static { $this->guestName = $v; return $this; }
    public function getGuestPhone(): string { return $this->guestPhone; }
    public function setGuestPhone(string $v): static { $this->guestPhone = $v; return $this; }
    public function getGuestEmail(): ?string { return $this->guestEmail; }
    public function getNotificationEmail(): ?string { return $this->guestEmail ?: $this->client?->getEmail(); }
    public function setGuestEmail(?string $v): static { $this->guestEmail = $v ?: null; return $this; }
    public function getNotes(): ?string { return $this->notes; }
    public function setNotes(?string $v): static { $this->notes = $v ?: null; return $this; }
    public function getSlotStart(): ?\DateTimeImmutable { return $this->slotStart; }
    public function setSlotStart(?\DateTimeImmutable $v): static { $this->slotStart = $v; return $this; }
    public function getSlotEnd(): ?\DateTimeImmutable { return $this->slotEnd; }
    public function setSlotEnd(?\DateTimeImmutable $v): static { $this->slotEnd = $v; return $this; }
    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): static { if (!in_array($status, ['pending','confirmed','cancelled','completed'], true)) throw new \InvalidArgumentException('Invalid status'); $this->status = $status; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
}
