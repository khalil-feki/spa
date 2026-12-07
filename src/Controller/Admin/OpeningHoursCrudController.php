<?php

namespace App\Controller\Admin;

use App\Entity\OpeningHours;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

final class OpeningHoursCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string { return OpeningHours::class; }

    public function configureFields(string $pageName): iterable
    {
        yield AssociationField::new('etablissement', 'Établissement');
        yield ChoiceField::new('dayOfWeek', 'Jour')->setChoices([
            'Lundi' => 1, 'Mardi' => 2, 'Mercredi' => 3, 'Jeudi' => 4,
            'Vendredi' => 5, 'Samedi' => 6, 'Dimanche' => 7,
        ]);
        yield TextField::new('opensAt', 'Ouverture')->setHelp('Format 24 h, HH:MM.');
        yield TextField::new('closesAt', 'Fermeture')->setHelp('Format 24 h, HH:MM.');
        yield BooleanField::new('closed', 'Fermé');
    }
}
