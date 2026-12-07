<?php

namespace App\Controller\Admin;

use App\Entity\Offer;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextEditorField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

final class OfferCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string { return Offer::class; }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('title', 'Titre');
        yield TextEditorField::new('description', 'Description');
        yield IntegerField::new('discountPercent', 'Remise (%)')->setHelp('Entre 1 et 100 pour rendre cette offre applicable à une réservation; 0 pour une annonce uniquement.');
        yield DateTimeField::new('startsAt', 'Début');
        yield DateTimeField::new('endsAt', 'Fin');
        yield BooleanField::new('active', 'Actif');
    }
}
