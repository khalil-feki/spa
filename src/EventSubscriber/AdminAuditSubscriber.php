<?php

namespace App\EventSubscriber;

use App\Entity\AuditLog;
use App\Entity\Booking;
use App\Entity\Closure;
use App\Entity\Etablissement;
use App\Entity\GiftCard;
use App\Entity\LoyaltyAccount;
use App\Entity\LoyaltyTransaction;
use App\Entity\Offer;
use App\Entity\OpeningHours;
use App\Entity\PromoCode;
use App\Entity\Realisation;
use App\Entity\Reward;
use App\Entity\Service;
use App\Entity\ServiceCategory;
use App\Entity\Setting;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\OnFlushEventArgs;
use Doctrine\ORM\Events;
use Symfony\Bundle\SecurityBundle\Security;

#[AsDoctrineListener(event: Events::onFlush)]
final class AdminAuditSubscriber
{
    private const AUDITED_ENTITIES = [
        Booking::class, Closure::class, Etablissement::class, GiftCard::class,
        LoyaltyAccount::class, LoyaltyTransaction::class, Offer::class,
        OpeningHours::class, PromoCode::class, Realisation::class, Reward::class,
        Service::class, ServiceCategory::class, Setting::class, User::class,
    ];

    public function __construct(private readonly Security $security) {}

    public function onFlush(OnFlushEventArgs $args): void
    {
        $actor = $this->security->getUser();
        if (!$actor instanceof User || !$this->security->isGranted('ROLE_ADMIN')) {
            return;
        }

        $entityManager = $args->getObjectManager();
        $unitOfWork = $entityManager->getUnitOfWork();
        $operations = [
            'created' => $unitOfWork->getScheduledEntityInsertions(),
            'updated' => $unitOfWork->getScheduledEntityUpdates(),
            'deleted' => $unitOfWork->getScheduledEntityDeletions(),
        ];

        foreach ($operations as $action => $entities) {
            foreach ($entities as $entity) {
                if (!in_array($entity::class, self::AUDITED_ENTITIES, true) || $entity instanceof AuditLog) {
                    continue;
                }

                $changeSet = $action === 'deleted' ? [] : $unitOfWork->getEntityChangeSet($entity);
                if ($entity instanceof User) {
                    unset($changeSet['password'], $changeSet['plainPassword']);
                }
                $summary = $this->summarize($entity, $changeSet);
                $log = (new AuditLog())
                    ->setActor($actor->getUserIdentifier())
                    ->setAction(sprintf('%s %s', $action, (new \ReflectionClass($entity))->getShortName()))
                    ->setDetails(json_encode($summary, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
                $entityManager->persist($log);
                $unitOfWork->computeChangeSet($entityManager->getClassMetadata(AuditLog::class), $log);
            }
        }
    }

    private function summarize(object $entity, array $changeSet): array
    {
        $id = method_exists($entity, 'getId') ? $entity->getId() : null;
        $summary = [
            'record' => $entity instanceof \Stringable ? (string) $entity : $entity::class,
            'id' => $id,
        ];
        foreach ($changeSet as $field => [$old, $new]) {
            $summary[$field] = ['from' => $this->value($old), 'to' => $this->value($new)];
        }
        return $summary;
    }

    private function value(mixed $value): mixed
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format(DATE_ATOM);
        }
        if (is_object($value)) {
            return $value instanceof \Stringable ? (string) $value : $value::class;
        }
        if (is_array($value)) {
            return array_values(array_filter($value, static fn (mixed $item): bool => is_scalar($item)));
        }
        return is_scalar($value) || $value === null ? $value : get_debug_type($value);
    }
}
