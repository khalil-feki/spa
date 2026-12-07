<?php
namespace App\Controller\Admin;
use App\Entity\Etablissement;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ImageField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
final class EtablissementCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string { return Etablissement::class; }
    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id')->onlyOnIndex();
        yield TextField::new('name','Nom');
        yield TextField::new('address','Adresse');
        yield TextField::new('phone','Téléphone');
        yield TextField::new('whatsapp','WhatsApp');
        yield TextField::new('openingHoursText','Horaires');
        yield ImageField::new('image','Image')->setBasePath('/uploads')->setUploadDir('public/uploads')->setUploadedFileNamePattern('[randomhash].[extension]');
        yield BooleanField::new('active','Actif');
        yield IntegerField::new('sortOrder','Ordre');
    }
}
