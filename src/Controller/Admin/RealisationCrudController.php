<?php
namespace App\Controller\Admin;
use App\Entity\Realisation;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField; use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField; use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField; use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
final class RealisationCrudController extends AbstractCrudController { public static function getEntityFqcn(): string{return Realisation::class;} public function configureFields(string $pageName): iterable { yield TextField::new('title','Titre'); yield TextField::new('stillImage','Image fixe'); yield TextField::new('video','Vidéo'); yield TextField::new('instagramUrl','Lien Instagram exact'); yield ChoiceField::new('type','Type')->setChoices(['Image'=>'image','Vidéo'=>'video']); yield BooleanField::new('published','Publié'); yield IntegerField::new('sortOrder','Ordre'); } }
