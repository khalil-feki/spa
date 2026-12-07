<?php

namespace App\Controller\Admin;

use App\Entity\LoyaltyTransaction;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

final class LoyaltyTransactionCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string { return LoyaltyTransaction::class; }

    public function configureActions(Actions $actions): Actions
    {
        return $actions->disable(Action::NEW, Action::EDIT, Action::DELETE, Action::BATCH_DELETE);
    }

    public function configureFields(string $pageName): iterable
    {
        yield AssociationField::new('account', 'Compte');
        yield IntegerField::new('points', 'Points');
        yield TextField::new('reason', 'Motif');
        yield DateTimeField::new('createdAt', 'Date');
    }
}
