<?php

namespace App\Controller;

use App\Repository\BookingRepository;
use App\Entity\GiftCard;
use App\Repository\LoyaltyAccountRepository;
use App\Repository\LoyaltyTransactionRepository;
use App\Repository\RewardRepository;
use App\Repository\UserRepository;
use App\Repository\GiftCardRepository;
use App\Service\LoyaltyLedger;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\DBAL\Platforms\MySQLPlatform;
use App\Entity\User;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\RateLimiter\RateLimiterFactory;

#[IsGranted('ROLE_CLIENT')]
final class AccountController extends AbstractController
{
    #[Route('/{_locale}/espace-client', name: 'app_account', requirements: ['_locale' => 'fr|en|ar'], defaults: ['_locale' => 'fr'])]
    public function index(Request $request, BookingRepository $bookings, LoyaltyAccountRepository $accounts, LoyaltyTransactionRepository $transactions, RewardRepository $rewards): Response
    {
        if ($this->isGranted('ROLE_ADMIN')) {
            return $this->redirectToRoute('admin');
        }
        if ($this->isGranted('ROLE_EMPLOYEE')) {
            return $this->redirectToRoute('app_employee_appointments', ['_locale' => $request->getLocale()]);
        }
        $user = $this->getUser();
        $account = $accounts->findOneBy(['user' => $user]);
        $history = $account ? $transactions->findBy(['account' => $account], ['createdAt' => 'DESC']) : [];
        return $this->render('account/index.html.twig', [
            'bookings' => $bookings->findBy(['client' => $user], ['slotStart' => 'DESC']),
            'account' => $account,
            'history' => $history,
            'rewards' => $rewards->findBy(['active' => true]),
        ]);
    }

    #[Route('/{_locale}/espace-client/carte-cadeau', name: 'app_gift_card_redeem', methods: ['POST'], requirements: ['_locale' => 'fr|en|ar'], defaults: ['_locale' => 'fr'])]
    public function redeemGiftCard(
        Request $request,
        GiftCardRepository $giftCards,
        LoyaltyAccountRepository $accounts,
        EntityManagerInterface $em,
        LoyaltyLedger $ledger,
        TranslatorInterface $translator,
        #[Autowire(service: 'limiter.gift_card')] RateLimiterFactory $limiter,
    ): Response {
        if (!$this->isCsrfTokenValid('gift_card_redeem', (string) $request->request->get('_token'))) {
            $this->addFlash('error', $translator->trans('flash.session_expired', [], 'messages', $request->getLocale()));
            return $this->redirectToRoute('app_account', ['_locale' => $request->getLocale()]);
        }

        $limit = $limiter->create($request->getClientIp() ?? 'unknown')->consume();
        if (!$limit->isAccepted()) {
            $this->addFlash('error', $translator->trans('account.gift_card_unavailable', [], 'messages', $request->getLocale()));
            return $this->redirectToRoute('app_account', ['_locale' => $request->getLocale()]);
        }

        $user = $this->getUser();
        $code = mb_strtoupper(trim((string) $request->request->get('gift_card_code')));
        $card = $giftCards->findOneBy(['code' => $code]);
        if (!$user instanceof User || !$card instanceof GiftCard || $card->isRedeemed()
            || $card->getPointsValue() < 1
            || ($card->getOwner() !== null && $card->getOwner()->getId() !== $user->getId())
        ) {
            $this->addFlash('error', $translator->trans('account.gift_card_unavailable', [], 'messages', $request->getLocale()));
            return $this->redirectToRoute('app_account', ['_locale' => $request->getLocale()]);
        }

        $connection = $em->getConnection();
        $connection->beginTransaction();
        try {
            $query = 'SELECT id FROM gift_card WHERE id = :id';
            if ($connection->getDatabasePlatform() instanceof MySQLPlatform) {
                $query .= ' FOR UPDATE';
            }
            $lockedId = $connection->executeQuery($query, ['id' => $card->getId()])->fetchOne();
            if ($lockedId === false) {
                throw new \DomainException('Gift card is unavailable.');
            }

            $em->refresh($card);
            if ($card->isRedeemed() || $card->getPointsValue() < 1
                || ($card->getOwner() !== null && $card->getOwner()->getId() !== $user->getId())
            ) {
                throw new \DomainException('Gift card is unavailable.');
            }

            $account = $accounts->findOneBy(['user' => $user]);
            if ($account === null) {
                $account = (new \App\Entity\LoyaltyAccount())->setUser($user);
                $em->persist($account);
            }
            $card->setRedeemed(true);
            if ($card->getOwner() === null) {
                $card->setOwner($user);
            }
            $ledger->apply($account, $card->getPointsValue(), 'Gift card redemption');
            $em->flush();
            $connection->commit();
        } catch (\DomainException) {
            if ($connection->isTransactionActive()) {
                $connection->rollBack();
            }
            $this->addFlash('error', $translator->trans('account.gift_card_unavailable', [], 'messages', $request->getLocale()));
            return $this->redirectToRoute('app_account', ['_locale' => $request->getLocale()]);
        } catch (\Throwable $exception) {
            if ($connection->isTransactionActive()) {
                $connection->rollBack();
            }
            throw $exception;
        }

        $this->addFlash('success', $translator->trans('account.gift_card_redeemed', [], 'messages', $request->getLocale()));
        return $this->redirectToRoute('app_account', ['_locale' => $request->getLocale()]);
    }

    #[Route('/{_locale}/espace-client/profil', name: 'app_account_profile', methods: ['GET', 'POST'], requirements: ['_locale' => 'fr|en|ar'], defaults: ['_locale' => 'fr'])]
    public function profile(Request $request, UserRepository $users, UserPasswordHasherInterface $hasher, EntityManagerInterface $em, TranslatorInterface $translator): Response
    {
        if ($this->isGranted('ROLE_ADMIN')) {
            return $this->redirectToRoute('admin');
        }
        if ($this->isGranted('ROLE_EMPLOYEE')) {
            return $this->redirectToRoute('app_employee_appointments', ['_locale' => $request->getLocale()]);
        }
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('profile_edit', (string) $request->request->get('_token'))) {
                $this->addFlash('error', $translator->trans('flash.session_expired', [], 'messages', $request->getLocale()));
                return $this->redirectToRoute('app_account_profile', ['_locale' => $request->getLocale()]);
            }

            $name = trim((string) $request->request->get('name'));
            $email = mb_strtolower(trim((string) $request->request->get('email')));
            $phone = trim((string) $request->request->get('phone'));
            $newPassword = (string) $request->request->get('new_password');
            $currentPassword = (string) $request->request->get('current_password');
            $emailOwner = $users->findOneBy(['email' => $email]);
            $passwordError = $newPassword !== ''
                && (!$hasher->isPasswordValid($user, $currentPassword) || strlen($newPassword) < 8);

            if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)
                || ($emailOwner instanceof User && $emailOwner->getId() !== $user->getId())
                || $passwordError
            ) {
                $this->addFlash('error', $translator->trans('account.profile_invalid', [], 'messages', $request->getLocale()));
                return $this->redirectToRoute('app_account_profile', ['_locale' => $request->getLocale()]);
            }

            $user->setFullName($name)->setEmail($email)->setPhone($phone !== '' ? $phone : null);
            if ($newPassword !== '') {
                $user->setPassword($hasher->hashPassword($user, $newPassword));
            }
            $em->flush();
            $this->addFlash('success', $translator->trans('account.profile_saved', [], 'messages', $request->getLocale()));
            return $this->redirectToRoute('app_account_profile', ['_locale' => $request->getLocale()]);
        }

        return $this->render('account/profile.html.twig', ['customer' => $user]);
    }

    #[Route('/{_locale}/espace-client/recompense/{id}', name: 'app_reward_redeem', methods: ['POST'], requirements: ['_locale' => 'fr|en|ar', 'id' => '\d+'])]
    public function redeem(Request $request, int $id, \App\Repository\RewardRepository $rewards, LoyaltyAccountRepository $accounts, EntityManagerInterface $em, LoyaltyLedger $ledger): Response
    {
        if (!$this->isCsrfTokenValid('redeem_'.$id, (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Session expirée.');
            return $this->redirectToRoute('app_account', ['_locale' => $request->getLocale()]);
        }
        $reward = $rewards->find($id);
        $account = $accounts->findOneBy(['user' => $this->getUser()]);
        if (!$reward || !$reward->isActive() || $reward->getPointsCost() <= 0 || !$account) {
            $this->addFlash('error', 'Cette récompense n’est pas disponible.');

            return $this->redirectToRoute('app_account', ['_locale' => $request->getLocale()]);
        }

        $connection = $em->getConnection();
        $connection->beginTransaction();

        try {
            $lockedId = $connection
                ->executeQuery('SELECT id FROM loyalty_account WHERE id = :id FOR UPDATE', ['id' => $account->getId()])
                ->fetchOne();

            if ($lockedId === false) {
                $connection->rollBack();
                $this->addFlash('error', 'Cette récompense n’est pas disponible.');

                return $this->redirectToRoute('app_account', ['_locale' => $request->getLocale()]);
            }

            $em->refresh($account);
            if ($account->getBalance() < $reward->getPointsCost()) {
                $connection->rollBack();
                $this->addFlash('error', 'Solde insuffisant.');

                return $this->redirectToRoute('app_account', ['_locale' => $request->getLocale()]);
            }

            $ledger->apply($account, -$reward->getPointsCost(), 'Échange: '.$reward->getName());
            $em->flush();
            $connection->commit();
            $this->addFlash('success', 'Récompense échangée avec succès.');
        } catch (\Throwable $exception) {
            if ($connection->isTransactionActive()) {
                $connection->rollBack();
            }

            throw $exception;
        }

        return $this->redirectToRoute('app_account', ['_locale' => $request->getLocale()]);
    }
}
