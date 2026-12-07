<?php

namespace App\Tests;

use App\Entity\Etablissement;
use App\Entity\Closure;
use App\Entity\OpeningHours;
use App\Entity\Service;
use App\Repository\BookingRepository;
use App\Repository\ClosureRepository;
use App\Repository\OpeningHoursRepository;
use App\Service\AvailabilityService;
use PHPUnit\Framework\TestCase;

final class AvailabilityServiceTest extends TestCase
{
    public function testItReturnsNoSlotsOnAClosedDay(): void
    {
        $bookingRepo = $this->createMock(BookingRepository::class);
        $hoursRepo = $this->createMock(OpeningHoursRepository::class);
        $closureRepo = $this->createMock(ClosureRepository::class);

        $hoursRepo->method('findOneBy')->willReturn((new OpeningHours())->setClosed(true));
        $closureRepo->method('findOneBy')->willReturn(null);
        $bookingRepo->expects(self::never())->method('findBusyIntervals');

        $service = (new Service())->setDurationMinutes(60);
        $establishment = (new Etablissement());
        $availability = new AvailabilityService($bookingRepo, $hoursRepo, $closureRepo);

        $slots = $availability->slots($establishment, $service, new \DateTimeImmutable('tomorrow 09:00'));
        self::assertSame([], $slots);
    }

    public function testOccupiedSlotsAreExcluded(): void
    {
        $bookingRepo = $this->createMock(BookingRepository::class);
        $hoursRepo = $this->createMock(OpeningHoursRepository::class);
        $closureRepo = $this->createMock(ClosureRepository::class);
        $hoursRepo->method('findOneBy')->willReturn(null);
        $closureRepo->method('findOneBy')->willReturn(null);
        $bookingRepo->expects(self::once())
            ->method('findBusyIntervals')
            ->willReturn([[
                'slotStart' => new \DateTimeImmutable('tomorrow 09:00'),
                'slotEnd' => new \DateTimeImmutable('tomorrow 20:00'),
            ]]);

        $service = (new Service())->setDurationMinutes(60);
        $availability = new AvailabilityService($bookingRepo, $hoursRepo, $closureRepo);

        self::assertSame([], $availability->slots((new Etablissement()), $service, new \DateTimeImmutable('tomorrow 09:00')));
    }

    public function testAvailabilityRejectsSlotsOutsideOpeningHoursAndNonSlotTimes(): void
    {
        $bookingRepo = $this->createMock(BookingRepository::class);
        $hoursRepo = $this->createMock(OpeningHoursRepository::class);
        $closureRepo = $this->createMock(ClosureRepository::class);
        $hoursRepo->method('findOneBy')->willReturn(null);
        $closureRepo->method('findOneBy')->willReturn(null);
        $bookingRepo->method('findBusyIntervals')->willReturn([]);

        $availability = new AvailabilityService($bookingRepo, $hoursRepo, $closureRepo);
        $establishment = new Etablissement();
        $service = (new Service())->setDurationMinutes(60);
        $date = new \DateTimeImmutable('tomorrow');

        self::assertFalse($availability->isAvailable($establishment, $service, $date->setTime(8, 30)));
        self::assertFalse($availability->isAvailable($establishment, $service, $date->setTime(9, 15)));
        self::assertTrue($availability->isAvailable($establishment, $service, $date->setTime(9, 0)));
        self::assertFalse($availability->isAvailable($establishment, $service, $date->setTime(18, 30)));
    }

    public function testAvailabilityRejectsClosedDates(): void
    {
        $bookingRepo = $this->createMock(BookingRepository::class);
        $hoursRepo = $this->createMock(OpeningHoursRepository::class);
        $closureRepo = $this->createMock(ClosureRepository::class);
        $hoursRepo->method('findOneBy')->willReturn(null);
        $closureRepo->method('findOneBy')->willReturn(new Closure());
        $bookingRepo->expects(self::never())->method('findBusyIntervals');

        $availability = new AvailabilityService($bookingRepo, $hoursRepo, $closureRepo);
        $service = (new Service())->setDurationMinutes(60);

        self::assertFalse($availability->isAvailable(
            new Etablissement(),
            $service,
            (new \DateTimeImmutable('tomorrow'))->setTime(9, 0),
        ));
    }
}
