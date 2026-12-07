<?php

namespace App\Repository;

use App\Entity\Booking;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class BookingRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Booking::class);
    }

    public function findOverlapping($etablissement, \DateTimeInterface $start, \DateTimeInterface $end, $employee = null): array
    {
        $qb = $this->createQueryBuilder('b')
            ->andWhere('b.status != :cancelled')
            ->andWhere('b.slotStart < :end AND b.slotEnd > :start')
            ->setParameter('cancelled', 'cancelled')
            ->setParameter('start', $start)
            ->setParameter('end', $end);
        if ($employee) {
            $qb->andWhere('(b.employee = :employee OR (b.employee IS NULL AND b.etablissement = :etablissement))')
                ->setParameter('employee', $employee)
                ->setParameter('etablissement', $etablissement);
        } else {
            $qb->andWhere('b.etablissement = :etablissement')->setParameter('etablissement', $etablissement);
        }
        return $qb->getQuery()->getResult();
    }

    /**
     * @return array<array{slotStart: \DateTimeInterface, slotEnd: \DateTimeInterface}>
     */
    public function findBusyIntervals($etablissement, \DateTimeInterface $start, \DateTimeInterface $end, $employee = null): array
    {
        $qb = $this->createQueryBuilder('b')
            ->select('b.slotStart', 'b.slotEnd', 'employee.fullName AS employeeName')
            ->leftJoin('b.employee', 'employee')
            ->andWhere('b.status != :cancelled')
            ->andWhere('b.slotStart < :end AND b.slotEnd > :start')
            ->setParameter('cancelled', 'cancelled')
            ->setParameter('start', $start)
            ->setParameter('end', $end);
        if ($employee) {
            $qb->andWhere('(b.employee = :employee OR (b.employee IS NULL AND b.etablissement = :etablissement))')
                ->setParameter('employee', $employee)
                ->setParameter('etablissement', $etablissement);
        } else {
            $qb->andWhere('b.etablissement = :etablissement')
                ->setParameter('etablissement', $etablissement);
        }
        return $qb->getQuery()->getArrayResult();
    }
}
