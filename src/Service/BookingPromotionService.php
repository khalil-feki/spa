<?php

namespace App\Service;

use App\Entity\Booking;
use App\Entity\Offer;
use App\Entity\PromoCode;
use App\Entity\Service;
use App\Repository\OfferRepository;
use App\Repository\PromoCodeRepository;

final class BookingPromotionService
{
    public function __construct(
        private readonly OfferRepository $offers,
        private readonly PromoCodeRepository $promoCodes,
    ) {}

    /**
     * @return array{discountPercent:int, priceAtBooking:string, finalPrice:string, title:?string, offer:?Offer, promoCode:?PromoCode}
     */
    public function quote(Service $service, ?string $code, ?int $offerId): array
    {
        $code = trim((string) $code);
        $hasCode = $code !== '';
        $hasOffer = $offerId !== null && $offerId > 0;
        if ($hasCode && $hasOffer) {
            throw new \DomainException('Only one promotion can be applied to a booking.');
        }

        $offer = null;
        $promoCode = null;
        $discountPercent = 0;
        $title = null;
        if ($hasCode) {
            $promoCode = $this->promoCodes->findOneBy(['code' => mb_strtoupper($code)]);
            if (!$promoCode instanceof PromoCode || !$promoCode->isValidAt(new \DateTimeImmutable())) {
                throw new \DomainException('This promo code is invalid or expired.');
            }
            $discountPercent = $promoCode->getDiscountPercent();
            $title = $promoCode->getName();
        } elseif ($hasOffer) {
            $offer = $this->offers->find($offerId);
            if (!$offer instanceof Offer || !$offer->isValidAt(new \DateTimeImmutable())) {
                throw new \DomainException('This offer is invalid or expired.');
            }
            $discountPercent = $offer->getDiscountPercent();
            $title = $offer->getTitle();
        }

        $price = $service->getPrice();
        return [
            'discountPercent' => $discountPercent,
            'priceAtBooking' => $price,
            'finalPrice' => $this->discountedPrice($price, $discountPercent),
            'title' => $title,
            'offer' => $offer,
            'promoCode' => $promoCode,
        ];
    }

    public function applyToBooking(Booking $booking, ?string $code, ?int $offerId): void
    {
        $service = $booking->getService();
        if (!$service instanceof Service) {
            throw new \InvalidArgumentException('A service is required to apply a promotion.');
        }

        $quote = $this->quote($service, $code, $offerId);
        $booking
            ->setOffer($quote['offer'])
            ->setPromoCode($quote['promoCode'])
            ->setDiscountPercent($quote['discountPercent'])
            ->setPriceAtBooking($quote['priceAtBooking'])
            ->setFinalPrice($quote['finalPrice']);
    }

    private function discountedPrice(string $price, int $discountPercent): string
    {
        if (!preg_match('/^\d+(?:\.\d{1,3})?$/', $price)) {
            throw new \InvalidArgumentException('Service prices must be non-negative decimals with at most three places.');
        }

        [$whole, $fraction] = array_pad(explode('.', $price, 2), 2, '');
        $milliunits = (int) $whole * 1000 + (int) str_pad($fraction, 3, '0');
        $discountedMilliunits = intdiv($milliunits * (100 - $discountPercent) + 50, 100);

        return sprintf('%d.%03d', intdiv($discountedMilliunits, 1000), $discountedMilliunits % 1000);
    }
}
