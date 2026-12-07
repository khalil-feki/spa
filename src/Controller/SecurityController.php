<?php

namespace App\Controller;

use App\Entity\LoyaltyAccount;
use App\Entity\PasswordResetRequest;
use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;
use Symfony\Contracts\Translation\TranslatorInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\RateLimiter\RateLimiterFactory;

final class SecurityController extends AbstractController
{
    #[Route('/{_locale}/connexion', name: 'app_login', requirements: ['_locale' => 'fr|en|ar'], defaults: ['_locale' => 'fr'])]
    public function login(AuthenticationUtils $authenticationUtils): Response
    {
        return $this->render('security/login.html.twig', ['last_username' => $authenticationUtils->getLastUsername(), 'error' => $authenticationUtils->getLastAuthenticationError()]);
    }

    #[Route('/{_locale}/mot-de-passe-oublie', name: 'app_forgot_password', methods: ['GET', 'POST'], requirements: ['_locale' => 'fr|en|ar'], defaults: ['_locale' => 'fr'])]
    public function forgotPassword(Request $request, UserRepository $users, EntityManagerInterface $em, MailerInterface $mailer, #[Autowire('%mailer_from%')] string $from, LoggerInterface $logger, TranslatorInterface $translator, #[Autowire(service: 'limiter.password_reset')] RateLimiterFactory $limiter): Response
    {
        if ($request->isMethod('POST')) {
            $limit = $limiter->create($request->getClientIp() ?? 'unknown')->consume();
            if (!$limit->isAccepted()) {
                $this->addFlash('error', $translator->trans('auth.reset_rate_limited', [], 'messages', $request->getLocale()));
                return $this->redirectToRoute('app_forgot_password', ['_locale' => $request->getLocale()]);
            }
            $email = mb_strtolower(trim((string) $request->request->get('email')));
            if (!$this->isCsrfTokenValid('forgot_password', (string) $request->request->get('_token'))) {
                $this->addFlash('error', $translator->trans('flash.session_expired', [], 'messages', $request->getLocale()));
                return $this->redirectToRoute('app_forgot_password', ['_locale' => $request->getLocale()]);
            }

            $user = filter_var($email, FILTER_VALIDATE_EMAIL) ? $users->findOneBy(['email' => $email]) : null;
            if ($user instanceof User && $user->isActive()) {
                $token = bin2hex(random_bytes(32));
                $reset = $em->getRepository(PasswordResetRequest::class)->findOneBy(['user' => $user]);
                if (!$reset instanceof PasswordResetRequest) {
                    $reset = (new PasswordResetRequest())->setUser($user);
                }
                $reset->setTokenHash(hash('sha256', $token))
                    ->setExpiresAt(new \DateTimeImmutable('+1 hour'));
                $em->persist($reset);
                $em->flush();

                try {
                    $url = $this->generateUrl('app_reset_password', [
                        '_locale' => $request->getLocale(),
                        'token' => $token,
                    ], \Symfony\Component\Routing\Generator\UrlGeneratorInterface::ABSOLUTE_URL);
                    $mailer->send((new Email())
                        ->from($from)
                        ->to($user->getEmail())
                        ->subject('Réinitialisation de votre mot de passe')
                        ->text("Pour choisir un nouveau mot de passe, ouvrez ce lien (valable une heure) :\n".$url));
                } catch (TransportExceptionInterface $exception) {
                    $logger->error('Password reset email could not be sent.', ['userId' => $user->getId(), 'exception' => $exception]);
                }
            }

            $this->addFlash('success', $translator->trans('auth.reset_email_generic', [], 'messages', $request->getLocale()));
            return $this->redirectToRoute('app_forgot_password', ['_locale' => $request->getLocale()]);
        }

        return $this->render('security/forgot_password.html.twig');
    }

    #[Route('/{_locale}/reinitialiser-mot-de-passe/{token}', name: 'app_reset_password', methods: ['GET', 'POST'], requirements: ['_locale' => 'fr|en|ar', 'token' => '[a-f0-9]{64}'], defaults: ['_locale' => 'fr'])]
    public function resetPassword(string $token, Request $request, EntityManagerInterface $em, UserPasswordHasherInterface $hasher, TranslatorInterface $translator): Response
    {
        $reset = $em->getRepository(PasswordResetRequest::class)->findOneBy(['tokenHash' => hash('sha256', $token)]);
        if (!$reset instanceof PasswordResetRequest || $reset->isExpired() || !$reset->getUser()?->isActive()) {
            if ($reset instanceof PasswordResetRequest) {
                $em->remove($reset);
                $em->flush();
            }
            $this->addFlash('error', $translator->trans('auth.reset_invalid', [], 'messages', $request->getLocale()));
            return $this->redirectToRoute('app_forgot_password', ['_locale' => $request->getLocale()]);
        }

        if ($request->isMethod('POST')) {
            $password = (string) $request->request->get('password');
            $confirmation = (string) $request->request->get('password_confirmation');
            if (!$this->isCsrfTokenValid('reset_password_'.$token, (string) $request->request->get('_token'))
                || strlen($password) < 8
                || $password !== $confirmation
            ) {
                $this->addFlash('error', $translator->trans('auth.reset_invalid_password', [], 'messages', $request->getLocale()));
                return $this->redirectToRoute('app_reset_password', ['_locale' => $request->getLocale(), 'token' => $token]);
            }

            $user = $reset->getUser();
            if (!$user instanceof User) {
                throw $this->createNotFoundException();
            }
            $user->setPassword($hasher->hashPassword($user, $password));
            $em->remove($reset);
            $em->flush();
            $this->addFlash('success', $translator->trans('auth.reset_success', [], 'messages', $request->getLocale()));
            return $this->redirectToRoute('app_login', ['_locale' => $request->getLocale()]);
        }

        return $this->render('security/reset_password.html.twig', ['token' => $token]);
    }

    #[Route('/{_locale}/inscription', name: 'app_register', methods: ['GET','POST'], requirements: ['_locale' => 'fr|en|ar'], defaults: ['_locale' => 'fr'])]
    public function register(Request $request, UserPasswordHasherInterface $hasher, EntityManagerInterface $em, UserRepository $users, TranslatorInterface $translator): Response
    {
        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('register', (string) $request->request->get('_token'))) {
                $this->addFlash('error', $translator->trans('flash.session_expired', [], 'messages', $request->getLocale()));

                return $this->redirectToRoute('app_register', ['_locale' => $request->getLocale()]);
            }

            $email = mb_strtolower(trim((string) $request->request->get('email')));
            $password = (string) $request->request->get('password');
            $name = trim((string) $request->request->get('name'));

            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8 || $name === '') {
                $this->addFlash('error', $translator->trans('flash.invalid_registration', [], 'messages', $request->getLocale()));
            } elseif ($users->findOneBy(['email' => $email])) {
                $this->addFlash('error', $translator->trans('flash.account_exists', [], 'messages', $request->getLocale()));
            } else {
                $user = (new User())
                    ->setEmail($email)
                    ->setFullName($name)
                    ->setPhone(trim((string) $request->request->get('phone')) ?: null)
                    ->setRoles(['ROLE_CLIENT']);
                $user->setPassword($hasher->hashPassword($user, $password));
                $account = (new LoyaltyAccount())->setUser($user);

                $em->persist($user);
                $em->persist($account);

                try {
                    $em->flush();
                } catch (UniqueConstraintViolationException) {
                    $this->addFlash('error', $translator->trans('flash.account_exists', [], 'messages', $request->getLocale()));

                    return $this->redirectToRoute('app_register', ['_locale' => $request->getLocale()]);
                }

                $this->addFlash('success', $translator->trans('flash.account_created', [], 'messages', $request->getLocale()));

                return $this->redirectToRoute('app_login', ['_locale' => $request->getLocale()]);
            }
        }

        return $this->render('security/register.html.twig', [
            'form_values' => [
                'name' => (string) $request->request->get('name', ''),
                'phone' => (string) $request->request->get('phone', ''),
                'email' => (string) $request->request->get('email', ''),
            ],
        ]);
    }

    #[Route('/{_locale}/deconnexion', name: 'app_logout', requirements: ['_locale' => 'fr|en|ar'])]
    public function logout(): void {}
}
