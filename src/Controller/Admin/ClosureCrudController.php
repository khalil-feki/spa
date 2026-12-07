<?php

namespace App\Controller\Admin;

use App\Entity\Closure;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

final class ClosureCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string { return Closure::class; }

    public function configureFields(string $pageName): iterable
    {
        yield AssociationField::new('etablissement', 'Établissement');
        yield DateField::new('date', 'Date de fermeture');
        yield TextField::new('reason', 'Motif');
    }
}
