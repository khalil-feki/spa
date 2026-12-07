<?php

namespace App\Controller\Admin;

use App\Entity\PromoCode;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

final class PromoCodeCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string { return PromoCode::class; }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('code', 'Code');
        yield TextField::new('name', 'Nom');
        yield IntegerField::new('discountPercent', 'Remise (%)')
            ->setFormTypeOption('attr', ['min' => 1, 'max' => 100])
            ->setHelp('Valeur entre 1 et 100.');
        yield DateTimeField::new('validFrom', 'Valide à partir de');
        yield DateTimeField::new('validUntil', 'Valide jusqu’au');
        yield BooleanField::new('active', 'Actif');
    }
}
