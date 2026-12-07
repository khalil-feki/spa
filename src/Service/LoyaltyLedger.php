<?php

namespace App\Service;

use App\Entity\LoyaltyAccount;
use App\Entity\LoyaltyTransaction;
use Doctrine\ORM\EntityManagerInterface;

final class LoyaltyLedger
{
    public function __construct(private readonly EntityManagerInterface $entityManager) {}

    public function apply(LoyaltyAccount $account, int $points, string $reason): LoyaltyTransaction
    {
        $reason = trim($reason);
        if ($points === 0 || $reason === '') {
            throw new \InvalidArgumentException('A non-zero point change and a reason are required.');
        }

        $newBalance = $account->getBalance() + $points;
        if ($newBalance < 0) {
            throw new \DomainException('The loyalty balance cannot be negative.');
        }

        $account->setBalance($newBalance);
        $transaction = (new LoyaltyTransaction())
            ->setAccount($account)
            ->setPoints($points)
            ->setReason(mb_substr($reason, 0, 120));
        $this->entityManager->persist($transaction);

        return $transaction;
    }
}
