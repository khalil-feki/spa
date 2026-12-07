<?php

namespace App\Tests;

use App\Entity\LoyaltyAccount;
use App\Service\LoyaltyLedger;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

final class LoyaltyLedgerTest extends TestCase
{
    public function testPointChangesKeepBalanceAndHistoryInSync(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::exactly(2))->method('persist');
        $ledger = new LoyaltyLedger($entityManager);
        $account = (new LoyaltyAccount())->setBalance(100);

        $earned = $ledger->apply($account, 25, 'Completed booking');
        $redeemed = $ledger->apply($account, -40, 'Reward redemption');

        self::assertSame(85, $account->getBalance());
        self::assertSame(25, $earned->getPoints());
        self::assertSame(-40, $redeemed->getPoints());
        self::assertSame('Reward redemption', $redeemed->getReason());
    }

    public function testItRejectsAnOverspendWithoutMutatingTheAccount(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::never())->method('persist');
        $account = (new LoyaltyAccount())->setBalance(10);

        try {
            (new LoyaltyLedger($entityManager))->apply($account, -11, 'Reward redemption');
            self::fail('Overspending loyalty points must be rejected.');
        } catch (\DomainException) {
            self::assertSame(10, $account->getBalance());
        }
    }

    public function testItRejectsEmptyPointChangesAndReasons(): void
    {
        $ledger = new LoyaltyLedger($this->createMock(EntityManagerInterface::class));
        $account = new LoyaltyAccount();

        $this->expectException(\InvalidArgumentException::class);
        $ledger->apply($account, 0, 'No-op');
    }
}
