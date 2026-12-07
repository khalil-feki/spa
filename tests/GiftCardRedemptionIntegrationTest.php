<?php

namespace App\Tests;

use App\Entity\GiftCard;
use App\Entity\LoyaltyAccount;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class GiftCardRedemptionIntegrationTest extends WebTestCase
{
    public function testGiftCardCanBeRedeemedOnceAndCreditsTheClientAccount(): void
    {
        if (!str_starts_with((string) ($_SERVER['DATABASE_URL'] ?? ''), 'mysql://')) {
            self::markTestSkipped('Run this integration test with phpunit.mysql.xml against the isolated MySQL test database.');
        }

        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $code = 'TEST'.strtoupper(bin2hex(random_bytes(8)));
        $user = (new User())
            ->setEmail('gift-card-'.bin2hex(random_bytes(6)).'@example.invalid')
            ->setFullName('Gift card integration test')
            ->setPassword('test-hash');
        $userId = null;

        try {
            $entityManager->persist($user);
            $entityManager->persist((new LoyaltyAccount())->setUser($user));
            $entityManager->persist((new GiftCard())->setCode($code)->setPointsValue(7));
            $entityManager->flush();
            $userId = $user->getId();
            $client->loginUser($user, 'main');

            $crawler = $client->request('GET', '/en/espace-client');
            $form = $crawler->selectButton('REDEEM GIFT CARD')->form();
            $form['gift_card_code'] = $code;
            $client->submit($form);
            self::assertResponseRedirects('/en/espace-client');
            $crawler = $client->followRedirect();
            self::assertStringContainsString('Gift card redeemed.', $crawler->filter('main')->text());

            $connection = static::getContainer()->get(EntityManagerInterface::class)->getConnection();
            $accountId = $connection->fetchOne('SELECT id FROM loyalty_account WHERE user_id = :userId', ['userId' => $userId]);
            self::assertNotFalse($accountId);
            self::assertSame('7', (string) $connection->fetchOne('SELECT balance FROM loyalty_account WHERE id = :id', ['id' => $accountId]));
            self::assertSame(1, (int) $connection->fetchOne(
                'SELECT COUNT(*) FROM loyalty_transaction WHERE account_id = :accountId AND reason = :reason',
                ['accountId' => $accountId, 'reason' => 'Gift card redemption'],
            ));

            $crawler = $client->request('GET', '/en/espace-client');
            $form = $crawler->selectButton('REDEEM GIFT CARD')->form();
            $form['gift_card_code'] = $code;
            $client->submit($form);
            $crawler = $client->followRedirect();
            self::assertStringContainsString('already been used', $crawler->filter('main')->text());
            self::assertSame('7', (string) $connection->fetchOne('SELECT balance FROM loyalty_account WHERE id = :id', ['id' => $accountId]));
            self::assertSame(1, (int) $connection->fetchOne(
                'SELECT COUNT(*) FROM loyalty_transaction WHERE account_id = :accountId AND reason = :reason',
                ['accountId' => $accountId, 'reason' => 'Gift card redemption'],
            ));
        } finally {
            $connection = static::getContainer()->get(EntityManagerInterface::class)->getConnection();
            if ($userId !== null) {
                $accountId = $connection->fetchOne('SELECT id FROM loyalty_account WHERE user_id = :userId', ['userId' => $userId]);
                if ($accountId !== false) {
                    $connection->delete('loyalty_transaction', ['account_id' => $accountId]);
                    $connection->delete('loyalty_account', ['id' => $accountId]);
                }
                $connection->delete('gift_card', ['code' => $code]);
                $connection->delete('app_user', ['id' => $userId]);
            }
        }
    }
}
