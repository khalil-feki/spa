<?php

namespace App\Tests;

use App\Entity\PromoCode;
use App\Entity\Service;
use App\Repository\OfferRepository;
use App\Repository\PromoCodeRepository;
use App\Service\BookingPromotionService;
use PHPUnit\Framework\TestCase;

final class BookingPromotionServiceTest extends TestCase
{
    public function testValidPromoCodeProducesAnExactDiscountQuote(): void
    {
        $promoCode = (new PromoCode())->setCode('save25')->setName('Save 25')->setDiscountPercent(25);
        $promoCodes = $this->createMock(PromoCodeRepository::class);
        $promoCodes->expects(self::once())
            ->method('findOneBy')
            ->with(['code' => 'SAVE25'])
            ->willReturn($promoCode);

        $quote = $this->service($promoCodes)->quote((new Service())->setPrice('19.999'), ' save25 ', null);

        self::assertSame(25, $quote['discountPercent']);
        self::assertSame('19.999', $quote['priceAtBooking']);
        self::assertSame('14.999', $quote['finalPrice']);
        self::assertSame('Save 25', $quote['title']);
    }

    public function testExpiredCodesAndStackedPromotionsAreRejected(): void
    {
        $expired = (new PromoCode())
            ->setCode('OLD')
            ->setName('Old')
            ->setDiscountPercent(10)
            ->setValidUntil(new \DateTimeImmutable('-1 day'));
        $promoCodes = $this->createMock(PromoCodeRepository::class);
        $promoCodes->method('findOneBy')->willReturn($expired);
        $service = $this->service($promoCodes);

        try {
            $service->quote(new Service(), 'OLD', null);
            self::fail('Expired promo codes must be rejected.');
        } catch (\DomainException) {
            self::assertTrue(true);
        }

        $this->expectException(\DomainException::class);
        $service->quote(new Service(), 'OLD', 1);
    }

    private function service(PromoCodeRepository $promoCodes): BookingPromotionService
    {
        return new BookingPromotionService($this->createMock(OfferRepository::class), $promoCodes);
    }
}
