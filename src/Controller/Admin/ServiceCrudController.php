<?php
namespace App\Controller\Admin;
use App\Entity\Service;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ImageField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\MoneyField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextEditorField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
final class ServiceCrudController extends AbstractCrudController
{ public static function getEntityFqcn(): string{return Service::class;} public function configureFields(string $pageName): iterable { yield AssociationField::new('category','Catégorie'); yield TextField::new('name','Nom'); yield TextEditorField::new('description','Description'); yield MoneyField::new('price','Prix')->setCurrency('TND')->setStoredAsCents(false); yield IntegerField::new('durationMinutes','Durée (min)'); yield ImageField::new('image','Image')->setBasePath('/uploads')->setUploadDir('public/uploads')->setUploadedFileNamePattern('[randomhash].[extension]'); yield BooleanField::new('active','Actif'); } }
