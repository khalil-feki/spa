<?php
namespace App\DataFixtures;

use App\Entity\Etablissement;
use App\Entity\LoyaltyAccount;
use App\Entity\Service;
use App\Entity\ServiceCategory;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class AppFixtures extends Fixture
{
    public function __construct(private readonly UserPasswordHasherInterface $hasher) {}

    public function load(ObjectManager $manager): void
    {
        foreach (['Menzah 8','Lac 2','La Marsa'] as $i => $name) {
            $e=(new Etablissement())->setName($name)->setAddress('Adresse à confirmer')->setOpeningHoursText('Horaires à confirmer')->setWhatsapp('21600000000')->setSortOrder($i);
            $manager->persist($e);
            $establishments[] = $e;
        }
        foreach (['Coiffure','Soins du visage','Soins du corps','Spa & hammam','Onglerie','Maquillage','Beauté','Prestations mariée'] as $i => $name) {
            $category=(new ServiceCategory())->setName($name)->setDescription('Description à confirmer')->setSortOrder($i);
            $manager->persist($category);
            $manager->persist((new Service())->setCategory($category)->setName('Prestation '.$name)->setDescription('Description à confirmer')->setPrice('75.000')->setDurationMinutes(60));
        }
        $admin=(new User())->setEmail('admin@fleurdelys.local')->setFullName('Administratrice')->setRoles(['ROLE_ADMIN']);
        $admin->setPassword($this->hasher->hashPassword($admin,'ChangeMe123!'));
        $manager->persist($admin);
        $manager->persist((new LoyaltyAccount())->setUser($admin));

        foreach ([
            ['employee1@fleurdelys.local','Salma Ben Ahmed'],
            ['employee2@fleurdelys.local','Nadia Trabelsi'],
            ['employee3@fleurdelys.local','Inès Mansour'],
        ] as $employeeIndex => [$email, $fullName]) {
            $employee=(new User())->setEmail($email)->setFullName($fullName)->setRoles(['ROLE_EMPLOYEE'])->setActive(true);
            $employee->addEstablishment($establishments[$employeeIndex]);
            $employee->setPassword($this->hasher->hashPassword($employee,'ChangeMe123!'));
            $manager->persist($employee);
            $manager->persist((new LoyaltyAccount())->setUser($employee));
        }
        $manager->flush();
    }
}
