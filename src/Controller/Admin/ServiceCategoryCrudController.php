<?php
namespace App\Controller\Admin;
use App\Entity\ServiceCategory;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ImageField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextEditorField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
final class ServiceCategoryCrudController extends AbstractCrudController
{ public static function getEntityFqcn(): string{return ServiceCategory::class;} public function configureFields(string $pageName): iterable { yield TextField::new('name','Nom'); yield TextEditorField::new('description','Description'); yield ImageField::new('image','Image')->setBasePath('/uploads')->setUploadDir('public/uploads')->setUploadedFileNamePattern('[randomhash].[extension]'); yield BooleanField::new('active','Actif'); yield IntegerField::new('sortOrder','Ordre'); } }
