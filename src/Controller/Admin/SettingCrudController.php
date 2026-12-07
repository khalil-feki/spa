<?php

namespace App\Controller\Admin;

use App\Entity\Setting;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

final class SettingCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string { return Setting::class; }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('name', 'Clé')->setHelp('Utilisez une clé stable. loyalty_points_per_completed_booking définit les points attribués à chaque rendez-vous terminé (0 désactive l’accumulation).');
        yield TextareaField::new('value', 'Valeur');
    }
}
