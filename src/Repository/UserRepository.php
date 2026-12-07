<?php

namespace App\Repository;

use App\Entity\Etablissement;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class UserRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }
    /** @return User[] */
    public function findEmployees(): array
    {
        return $this->createQueryBuilder('u')
            ->andWhere('u.roles LIKE :role')
            ->andWhere('u.active = true')
            ->setParameter('role', '%ROLE_EMPLOYEE%')
            ->orderBy('u.fullName', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /** @return User[] */
    public function findEmployeesForEstablishment(Etablissement $establishment): array
    {
        return $this->createQueryBuilder('u')
            ->innerJoin('u.establishments', 'establishment')
            ->andWhere('u.roles LIKE :role')
            ->andWhere('u.active = true')
            ->andWhere('establishment = :establishment')
            ->setParameter('role', '%ROLE_EMPLOYEE%')
            ->setParameter('establishment', $establishment)
            ->orderBy('u.fullName', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
