<?php
namespace App\Controller\Admin;
use App\Entity\User;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\ArrayField; use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField; use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class UserCrudController extends AbstractCrudController
{
    public function __construct(private readonly UserPasswordHasherInterface $passwordHasher) {}

    public static function getEntityFqcn(): string { return User::class; }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('email','E-mail');
        yield TextField::new('fullName','Nom');
        yield TextField::new('phone','Téléphone');
        yield ArrayField::new('roles','Rôles');
        yield AssociationField::new('establishments', 'Établissements autorisés')
            ->autocomplete()
            ->setRequired(false);
        yield TextField::new('plainPassword','Mot de passe')
            ->setFormType(PasswordType::class)
            ->setRequired($pageName === Crud::PAGE_NEW);
        yield BooleanField::new('active','Actif');
    }

    public function persistEntity(EntityManagerInterface $entityManager, object $entityInstance): void
    {
        if (!$entityInstance instanceof User) {
            return;
        }

        $plainPassword = $entityInstance->getPlainPassword();
        if (!is_string($plainPassword) || strlen($plainPassword) < 8) {
            throw new \InvalidArgumentException('Le mot de passe doit contenir au moins 8 caractères.');
        }

        $entityInstance->setPassword($this->passwordHasher->hashPassword($entityInstance, $plainPassword));
        $entityInstance->setPlainPassword(null);
        parent::persistEntity($entityManager, $entityInstance);
    }

    public function updateEntity(EntityManagerInterface $entityManager, object $entityInstance): void
    {
        if (!$entityInstance instanceof User) {
            parent::updateEntity($entityManager, $entityInstance);
            return;
        }

        $plainPassword = $entityInstance->getPlainPassword();
        if (is_string($plainPassword) && $plainPassword !== '') {
            if (strlen($plainPassword) < 8) {
                throw new \InvalidArgumentException('Le mot de passe doit contenir au moins 8 caractères.');
            }
            $entityInstance->setPassword($this->passwordHasher->hashPassword($entityInstance, $plainPassword));
        }
        $entityInstance->setPlainPassword(null);
        parent::updateEntity($entityManager, $entityInstance);
    }
}
