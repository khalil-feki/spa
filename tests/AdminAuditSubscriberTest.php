<?php

namespace App\Tests;

use App\Entity\AuditLog;
use App\Entity\Setting;
use App\Entity\User;
use App\EventSubscriber\AdminAuditSubscriber;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\OnFlushEventArgs;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\UnitOfWork;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\SecurityBundle\Security;

final class AdminAuditSubscriberTest extends TestCase
{
    public function testCreatedSettingsIncludeTheirChangedValuesInTheAuditLog(): void
    {
        $setting = (new Setting())
            ->setName('runtime_verification')
            ->setValue('temporary-check');
        $unitOfWork = $this->createMock(UnitOfWork::class);
        $unitOfWork->method('getScheduledEntityInsertions')->willReturn([$setting]);
        $unitOfWork->method('getScheduledEntityUpdates')->willReturn([]);
        $unitOfWork->method('getScheduledEntityDeletions')->willReturn([]);
        $unitOfWork->method('getEntityChangeSet')->with($setting)->willReturn([
            'name' => [null, 'runtime_verification'],
            'value' => [null, 'temporary-check'],
        ]);
        $unitOfWork->expects(self::once())->method('computeChangeSet');

        $metadata = $this->createMock(ClassMetadata::class);
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->method('getUnitOfWork')->willReturn($unitOfWork);
        $entityManager->method('getClassMetadata')->with(AuditLog::class)->willReturn($metadata);

        $auditLog = null;
        $entityManager->expects(self::once())
            ->method('persist')
            ->willReturnCallback(static function (object $entity) use (&$auditLog): void {
                if ($entity instanceof AuditLog) {
                    $auditLog = $entity;
                }
            });

        $security = $this->createMock(Security::class);
        $security->method('getUser')->willReturn(new User());
        $security->method('isGranted')->with('ROLE_ADMIN')->willReturn(true);

        (new AdminAuditSubscriber($security))->onFlush(new OnFlushEventArgs($entityManager));

        self::assertInstanceOf(AuditLog::class, $auditLog);
        self::assertStringContainsString('"name":{"from":null,"to":"runtime_verification"}', $auditLog->getDetails());
        self::assertStringContainsString('"value":{"from":null,"to":"temporary-check"}', $auditLog->getDetails());
    }
}
