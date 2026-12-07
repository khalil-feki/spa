<?php
namespace App\Controller\Admin;
use App\Entity\Booking;
use App\Entity\User;
use App\Service\BookingNotificationService;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Collection\FieldCollection;
use EasyCorp\Bundle\EasyAdminBundle\Collection\FilterCollection;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\SearchDto;
use Doctrine\ORM\QueryBuilder;
final class BookingCrudController extends AbstractCrudController
{
 public function __construct(private readonly BookingNotificationService $notifications) {}

 public static function getEntityFqcn(): string{return Booking::class;}
 public function configureFields(string $pageName): iterable
 {
  yield AssociationField::new('etablissement','Établissement');
  yield AssociationField::new('service','Prestation');
  yield AssociationField::new('employee','Employée');
  yield TextField::new('guestName','Nom');
  yield TextField::new('guestPhone','Téléphone');
  yield TextField::new('guestEmail','E-mail');
  yield DateTimeField::new('slotStart','Début');
  yield DateTimeField::new('slotEnd','Fin');
  yield ChoiceField::new('status','Statut')->setChoices(['En attente'=>'pending','Confirmée'=>'confirmed','Annulée'=>'cancelled','Terminée'=>'completed']);
 }
 public function updateEntity(EntityManagerInterface $entityManager, object $entityInstance): void
 {
  if (!$entityInstance instanceof Booking) {
   parent::updateEntity($entityManager, $entityInstance);
   return;
  }
  $previous = $entityManager->getUnitOfWork()->getOriginalEntityData($entityInstance)['status'] ?? $entityInstance->getStatus();
  parent::updateEntity($entityManager, $entityInstance);
  if ($previous !== $entityInstance->getStatus()) {
   $this->notifications->statusChanged($entityInstance);
  }
 }

 public function persistEntity(EntityManagerInterface $entityManager, object $entityInstance): void
 {
  if ($entityInstance instanceof Booking && $entityInstance->getEmployee() && $entityInstance->getEtablissement()
      && !$entityInstance->getEmployee()->worksAt($entityInstance->getEtablissement())) {
   throw new \InvalidArgumentException('L’employée ne travaille pas dans cet établissement.');
  }
  parent::persistEntity($entityManager, $entityInstance);
 }
 public function createIndexQueryBuilder(SearchDto $searchDto, EntityDto $entityDto, FieldCollection $fields, FilterCollection $filters): QueryBuilder
 {
  $queryBuilder = parent::createIndexQueryBuilder($searchDto, $entityDto, $fields, $filters);
  $user = $this->getUser();
  if ($user instanceof User && in_array('ROLE_EMPLOYEE', $user->getRoles(), true) && !in_array('ROLE_ADMIN', $user->getRoles(), true)) {
   $queryBuilder->andWhere('entity.employee = :employee')->setParameter('employee', $user);
  }
  return $queryBuilder;
 }
}
