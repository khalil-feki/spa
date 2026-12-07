<?php

namespace App\Service;

use App\Entity\Etablissement;
use App\Entity\Service as SpaService;
use App\Entity\User;
use App\Repository\BookingRepository;
use App\Repository\ClosureRepository;
use App\Repository\OpeningHoursRepository;

final class AvailabilityService
{
    public function __construct(
        private readonly BookingRepository $bookings,
        private readonly OpeningHoursRepository $openingHours,
        private readonly ClosureRepository $closures,
    ) {}

    /** @return string[] */
    public function slots(Etablissement $establishment, SpaService $service, \DateTimeImmutable $date, ?User $employee = null): array
    {
        $day = (int) $date->format('N');
        $schedule = $this->openingHours->findOneBy(['etablissement' => $establishment, 'dayOfWeek' => $day]);
        if ($schedule && $schedule->isClosed()) return [];

        $closureDate = \DateTime::createFromImmutable($date)->setTime(0, 0);
        $closure = $this->closures->findOneBy(['etablissement' => $establishment, 'date' => $closureDate]);
        if ($closure) return [];

        $opens = $schedule?->getOpensAt() ?? '09:00';
        $closes = $schedule?->getClosesAt() ?? '19:00';
        [$oh, $om] = array_map('intval', explode(':', $opens));
        [$ch, $cm] = array_map('intval', explode(':', $closes));

        $start = \DateTimeImmutable::createFromInterface($date)->setTime($oh, $om);
        $end = \DateTimeImmutable::createFromInterface($date)->setTime($ch, $cm);
        if ($end <= $start) return [];

        $duration = $service->getDurationMinutes();
        if ($duration <= 0) return [];

        $busyIntervals = $this->bookings->findBusyIntervals($establishment, $start, $end, $employee);
        $slots = [];

        for ($cursor = $start; $cursor->modify("+{$duration} minutes") <= $end; $cursor = $cursor->modify('+30 minutes')) {
            $slotEnd = $cursor->modify("+{$duration} minutes");
            $isBusy = false;

            foreach ($busyIntervals as $interval) {
                if ($interval['slotStart'] < $slotEnd && $interval['slotEnd'] > $cursor) {
                    $isBusy = true;
                    break;
                }
            }

            if (!$isBusy && $cursor > new \DateTimeImmutable()) $slots[] = $cursor->format('Y-m-d H:i');
        }

        return $slots;
    }

    public function isAvailable(Etablissement $establishment, SpaService $service, \DateTimeImmutable $start, ?User $employee = null): bool
    {
        return in_array(
            $start->format('Y-m-d H:i'),
            $this->slots($establishment, $service, $start->setTime(0, 0), $employee),
            true,
        );
    }

    /** @return array<int, array{slotStart: mixed, slotEnd: mixed, employeeName: ?string}> */
    public function busyIntervals(Etablissement $establishment, \DateTimeImmutable $start, \DateTimeImmutable $end, ?User $employee = null): array
    {
        return array_map(function (array $interval): array {
            $interval['slotStart'] = $interval['slotStart'] instanceof \DateTimeInterface
                ? $interval['slotStart']->format('Y-m-d H:i')
                : (string) $interval['slotStart'];
            $interval['slotEnd'] = $interval['slotEnd'] instanceof \DateTimeInterface
                ? $interval['slotEnd']->format('Y-m-d H:i')
                : (string) $interval['slotEnd'];
            return $interval;
        }, $this->bookings->findBusyIntervals($establishment, $start, $end, $employee));
    }
}
