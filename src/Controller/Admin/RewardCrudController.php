<?php
namespace App\Controller\Admin;
use App\Entity\Reward;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField; use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField; use EasyCorp\Bundle\EasyAdminBundle\Field\TextEditorField; use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
final class RewardCrudController extends AbstractCrudController { public static function getEntityFqcn(): string{return Reward::class;} public function configureFields(string $pageName): iterable { yield TextField::new('name','Nom'); yield TextEditorField::new('description','Description'); yield IntegerField::new('pointsCost','Coût en points'); yield BooleanField::new('active','Actif'); } }
