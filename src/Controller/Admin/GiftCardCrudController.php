<?php

namespace App\Controller\Admin;

use App\Entity\GiftCard;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

final class GiftCardCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string { return GiftCard::class; }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('code', 'Code')->setHelp('Laissez vide pour générer un code aléatoire.');
        yield IntegerField::new('pointsValue', 'Valeur (points)')
            ->setFormTypeOption('attr', ['min' => 1])
            ->setHelp('Points ajoutés au compte lors de la première utilisation du code.');
        yield AssociationField::new('owner', 'Cliente');
        yield BooleanField::new('redeemed', 'Utilisée');
    }

    public function persistEntity(EntityManagerInterface $entityManager, object $entityInstance): void
    {
        if ($entityInstance instanceof GiftCard && trim($entityInstance->getCode()) === '') {
            $entityInstance->setCode(bin2hex(random_bytes(8)));
        }

        parent::persistEntity($entityManager, $entityInstance);
    }
}
