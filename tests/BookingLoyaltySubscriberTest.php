<?php

namespace App\Tests;

use App\Entity\Booking;
use App\Entity\LoyaltyAccount;
use App\Entity\LoyaltyTransaction;
use App\Entity\Setting;
use App\Entity\User;
use App\EventSubscriber\BookingLoyaltySubscriber;
use App\Repository\LoyaltyAccountRepository;
use App\Repository\SettingRepository;
use App\Service\LoyaltyLedger;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\OnFlushEventArgs;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\UnitOfWork;
use PHPUnit\Framework\TestCase;

final class BookingLoyaltySubscriberTest extends TestCase
{
    public function testPointsAreAwardedOnlyWhenAClientBookingBecomesCompleted(): void
    {
        $client = new User();
        $account = (new LoyaltyAccount())->setUser($client)->setBalance(5);
        $booking = (new Booking())->setClient($client)->setStatus('completed');
        $setting = (new Setting())->setName('loyalty_points_per_completed_booking')->setValue('20');

        $settings = $this->createMock(SettingRepository::class);
        $settings->expects(self::once())->method('findOneBy')->with(['name' => 'loyalty_points_per_completed_booking'])->willReturn($setting);
        $accounts = $this->createMock(LoyaltyAccountRepository::class);
        $accounts->expects(self::once())->method('findOneBy')->with(['user' => $client])->willReturn($account);

        $unitOfWork = $this->createMock(UnitOfWork::class);
        $unitOfWork->method('getScheduledEntityInsertions')->willReturn([]);
        $unitOfWork->method('getScheduledEntityUpdates')->willReturn([$booking]);
        $unitOfWork->method('isScheduledForInsert')->with($booking)->willReturn(false);
        $unitOfWork->method('getEntityChangeSet')->with($booking)->willReturn([
            'status' => ['confirmed', 'completed'],
        ]);
        $metadata = $this->createMock(ClassMetadata::class);
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->method('getUnitOfWork')->willReturn($unitOfWork);
        $entityManager->method('getClassMetadata')->willReturn($metadata);
        $entityManager->expects(self::once())->method('persist')->with(self::isInstanceOf(LoyaltyTransaction::class));
        $unitOfWork->expects(self::once())->method('computeChangeSet')->with($metadata, self::isInstanceOf(LoyaltyTransaction::class));
        $unitOfWork->expects(self::exactly(2))->method('recomputeSingleEntityChangeSet');

        (new BookingLoyaltySubscriber($settings, $accounts, new LoyaltyLedger($entityManager)))
            ->onFlush(new OnFlushEventArgs($entityManager));

        self::assertSame(25, $account->getBalance());
        self::assertNotNull($booking->getLoyaltyAwardedAt());
    }

    public function testAlreadyAwardedBookingsDoNotEarnPointsAgain(): void
    {
        $booking = (new Booking())
            ->setClient(new User())
            ->setStatus('completed')
            ->setLoyaltyAwardedAt(new \DateTimeImmutable('-1 day'));
        $settings = $this->createMock(SettingRepository::class);
        $settings->expects(self::never())->method('findOneBy');
        $accounts = $this->createMock(LoyaltyAccountRepository::class);
        $accounts->expects(self::never())->method('findOneBy');

        $unitOfWork = $this->createMock(UnitOfWork::class);
        $unitOfWork->method('getScheduledEntityInsertions')->willReturn([]);
        $unitOfWork->method('getScheduledEntityUpdates')->willReturn([$booking]);
        $unitOfWork->method('isScheduledForInsert')->with($booking)->willReturn(false);
        $unitOfWork->method('getEntityChangeSet')->with($booking)->willReturn([
            'status' => ['confirmed', 'completed'],
        ]);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->method('getUnitOfWork')->willReturn($unitOfWork);
        $entityManager->expects(self::never())->method('persist');

        (new BookingLoyaltySubscriber($settings, $accounts, new LoyaltyLedger($entityManager)))
            ->onFlush(new OnFlushEventArgs($entityManager));
    }
}
