<?php

namespace App\Service;

use App\Entity\Booking;
use Doctrine\ORM\EntityManagerInterface;

final class BookingReservationService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly AvailabilityService $availability,
    ) {}

    public function reserve(Booking $booking): void
    {
        $establishment = $booking->getEtablissement();
        $service = $booking->getService();
        $employee = $booking->getEmployee();
        $slot = $booking->getSlotStart();
        if (!$establishment || !$service || !$employee || !$slot) {
            throw new \InvalidArgumentException('A booking requires a location, treatment, employee, and start time.');
        }

        $connection = $this->entityManager->getConnection();
        $connection->beginTransaction();
        try {
            $lockedId = $connection->executeQuery(
                'SELECT id FROM app_user WHERE id = :id FOR UPDATE',
                ['id' => $employee->getId()],
            )->fetchOne();
            if ($lockedId === false || !$this->availability->isAvailable($establishment, $service, $slot, $employee)) {
                throw new \DomainException('Ce créneau n’est plus disponible.');
            }

            $this->entityManager->persist($booking);
            $this->entityManager->flush();
            $connection->commit();
        } catch (\Throwable $exception) {
            if ($connection->isTransactionActive()) {
                $connection->rollBack();
            }
            throw $exception;
        }
    }
}
