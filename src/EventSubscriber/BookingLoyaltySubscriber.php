<?php

namespace App\EventSubscriber;

use App\Entity\Booking;
use App\Entity\LoyaltyAccount;
use App\Entity\LoyaltyTransaction;
use App\Service\LoyaltyLedger;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\OnFlushEventArgs;
use Doctrine\ORM\Events;
use App\Repository\SettingRepository;
use App\Repository\LoyaltyAccountRepository;

#[AsDoctrineListener(event: Events::onFlush)]
final class BookingLoyaltySubscriber
{
    private const POINTS_PER_COMPLETED_BOOKING = 'loyalty_points_per_completed_booking';

    public function __construct(
        private readonly SettingRepository $settings,
        private readonly LoyaltyAccountRepository $accounts,
        private readonly LoyaltyLedger $ledger,
    ) {}

    public function onFlush(OnFlushEventArgs $args): void
    {
        $entityManager = $args->getObjectManager();
        $unitOfWork = $entityManager->getUnitOfWork();
        $bookings = array_merge(
            $unitOfWork->getScheduledEntityInsertions(),
            $unitOfWork->getScheduledEntityUpdates(),
        );

        foreach ($bookings as $booking) {
            if (!$booking instanceof Booking || !$this->wasJustCompleted($booking, $unitOfWork)) {
                continue;
            }

            $client = $booking->getClient();
            if ($booking->getLoyaltyAwardedAt() !== null || $client === null) {
                continue;
            }

            $setting = $this->settings->findOneBy(['name' => self::POINTS_PER_COMPLETED_BOOKING]);
            $rawPoints = trim((string) $setting?->getValue());
            if ($rawPoints === '') {
                continue;
            }
            $points = filter_var($rawPoints, FILTER_VALIDATE_INT);
            if ($points === false || $points < 0) {
                throw new \UnexpectedValueException(sprintf('The "%s" setting must be a non-negative integer.', self::POINTS_PER_COMPLETED_BOOKING));
            }
            if ($points === 0) {
                continue;
            }

            $account = $this->accounts->findOneBy(['user' => $client]);
            $isNewAccount = !($account instanceof LoyaltyAccount);
            if (!$account instanceof LoyaltyAccount) {
                $account = (new LoyaltyAccount())->setUser($client);
                $entityManager->persist($account);
            }

            $transaction = $this->ledger->apply($account, $points, 'Completed booking');
            $accountMetadata = $entityManager->getClassMetadata(LoyaltyAccount::class);
            if ($isNewAccount) {
                $unitOfWork->computeChangeSet($accountMetadata, $account);
            } else {
                $unitOfWork->recomputeSingleEntityChangeSet($accountMetadata, $account);
            }
            $unitOfWork->computeChangeSet($entityManager->getClassMetadata(LoyaltyTransaction::class), $transaction);

            $booking->setLoyaltyAwardedAt(new \DateTimeImmutable());
            $bookingMetadata = $entityManager->getClassMetadata(Booking::class);
            if ($unitOfWork->isScheduledForInsert($booking)) {
                $unitOfWork->computeChangeSet($bookingMetadata, $booking);
            } else {
                $unitOfWork->recomputeSingleEntityChangeSet($bookingMetadata, $booking);
            }
        }
    }

    private function wasJustCompleted(Booking $booking, \Doctrine\ORM\UnitOfWork $unitOfWork): bool
    {
        if ($booking->getStatus() !== 'completed') {
            return false;
        }

        if ($unitOfWork->isScheduledForInsert($booking)) {
            return true;
        }

        $statusChange = $unitOfWork->getEntityChangeSet($booking)['status'] ?? null;
        return is_array($statusChange) && $statusChange[0] !== 'completed' && $statusChange[1] === 'completed';
    }
}
