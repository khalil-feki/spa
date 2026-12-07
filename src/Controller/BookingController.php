<?php

namespace App\Controller;

use App\Entity\Booking;
use App\Entity\User;
use App\Repository\EtablissementRepository;
use App\Repository\OfferRepository;
use App\Repository\ServiceCategoryRepository;
use App\Repository\ServiceRepository;
use App\Repository\UserRepository;
use App\Service\AvailabilityService;
use App\Service\BookingReservationService;
use App\Service\BookingPromotionService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Psr\Log\LoggerInterface;
use Symfony\Component\Routing\Attribute\Route;
use App\Service\BookingNotificationService;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Contracts\Translation\TranslatorInterface;

final class BookingController extends AbstractController
{
    #[Route('/{_locale}/reserver', name: 'app_booking', methods: ['GET'], requirements: ['_locale' => 'fr|en|ar'], defaults: ['_locale' => 'fr'])]
    public function form(EtablissementRepository $etablissements, ServiceCategoryRepository $categories, OfferRepository $offers): Response
    {
        return $this->render('booking/index.html.twig', [
            'etablissements' => $etablissements->findBy(['active' => true], ['sortOrder' => 'ASC']),
            'categories' => $categories->findBy(['active' => true], ['sortOrder' => 'ASC']),
            'offers' => array_values(array_filter(
                $offers->findBy(['active' => true]),
                static fn (\App\Entity\Offer $offer): bool => $offer->isValidAt(new \DateTimeImmutable()),
            )),
            'customer' => $this->getUser() instanceof User ? $this->getUser() : null,
        ]);
    }

    #[Route('/{_locale}/api/promotion-quote', name: 'app_booking_promotion_quote', methods: ['GET'], requirements: ['_locale' => 'fr|en|ar'])]
    public function promotionQuote(Request $request, ServiceRepository $services, BookingPromotionService $promotions, TranslatorInterface $translator): JsonResponse
    {
        $service = $services->find((int) $request->query->get('service'));
        if (!$service instanceof \App\Entity\Service || !$service->isActive()) {
            return $this->json(['error' => $translator->trans('booking.promotion_invalid', [], 'messages', $request->getLocale())], Response::HTTP_BAD_REQUEST);
        }

        $code = trim((string) $request->query->get('code'));
        $offerValue = trim((string) $request->query->get('offer'));
        $offerId = $offerValue === '' ? null : filter_var($offerValue, FILTER_VALIDATE_INT);
        if ($offerValue !== '' && (!is_int($offerId) || $offerId < 1)) {
            return $this->json(['error' => $translator->trans('booking.promotion_invalid', [], 'messages', $request->getLocale())], Response::HTTP_BAD_REQUEST);
        }

        try {
            $quote = $promotions->quote($service, $code, $offerId);
        } catch (\DomainException|\InvalidArgumentException) {
            return $this->json(['error' => $translator->trans('booking.promotion_invalid', [], 'messages', $request->getLocale())], Response::HTTP_BAD_REQUEST);
        }

        return $this->json([
            'discountPercent' => $quote['discountPercent'],
            'priceAtBooking' => $quote['priceAtBooking'],
            'finalPrice' => $quote['finalPrice'],
            'title' => $quote['title'],
        ]);
    }

    #[Route('/{_locale}/api/employees', name: 'app_booking_employees', methods: ['GET'], requirements: ['_locale' => 'fr|en|ar'])]
    public function employees(Request $request, EtablissementRepository $etablissements, UserRepository $users): JsonResponse
    {
        $establishment = $etablissements->find((int) $request->query->get('etablissement'));
        if (!$establishment?->isActive()) {
            return $this->json(['employees' => []]);
        }

        return $this->json(['employees' => array_map(
            static fn (User $employee): array => ['id' => $employee->getId(), 'name' => $employee->getFullName() ?: $employee->getEmail()],
            $users->findEmployeesForEstablishment($establishment),
        )]);
    }

    #[Route('/{_locale}/api/slots', name: 'app_booking_slots', methods: ['GET'], requirements: ['_locale' => 'fr|en|ar'])]
    public function slots(Request $request, EtablissementRepository $etablissements, ServiceRepository $services, AvailabilityService $availability, UserRepository $users): JsonResponse
    {
        $establishment = $etablissements->find((int) $request->query->get('etablissement'));
        $service = $services->find((int) $request->query->get('service'));
        $employeeId = (int) $request->query->get('employee');
        $employee = $employeeId > 0 ? $users->find($employeeId) : null;
        if ($employeeId <= 0 || !$employee instanceof User || !$employee->isActive()
            || !in_array('ROLE_EMPLOYEE', $employee->getRoles(), true)
            || !$establishment?->isActive()
            || !$employee->worksAt($establishment)
        ) {
            return $this->json(['slots' => [], 'busy' => []], Response::HTTP_BAD_REQUEST);
        }
        $dateValue = (string) $request->query->get('date');
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $dateValue);
        $dateErrors = \DateTimeImmutable::getLastErrors();
        if (
            !$establishment?->isActive()
            || !$service?->isActive()
            || !$service->getCategory()?->isActive()
            || !$date
            || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))
            || $date->format('Y-m-d') !== $dateValue
        ) {
            return $this->json(['slots' => []], Response::HTTP_BAD_REQUEST);
        }

        $start = \DateTimeImmutable::createFromInterface($date)->setTime(9, 0);
        $end = \DateTimeImmutable::createFromInterface($date)->setTime(19, 0);
        $busy = $availability->busyIntervals($establishment, $start, $end, $employee);
        return $this->json(['slots' => $availability->slots($establishment, $service, $date, $employee), 'busy' => $busy]);
    }

    #[Route('/{_locale}/api/services', name: 'app_booking_services', methods: ['GET'], requirements: ['_locale' => 'fr|en|ar'])]
    public function services(Request $request, ServiceCategoryRepository $categories, ServiceRepository $services): JsonResponse
    {
        $categoryId = (int) $request->query->get('category');
        $category = $categories->find($categoryId);
        if (!$category?->isActive()) {
            return $this->json(['services' => []]);
        }

        $items = $services->findBy(['category' => $categoryId, 'active' => true]);
        return $this->json(['services' => array_map(fn($s) => ['id' => $s->getId(), 'name' => $s->getName(), 'duration' => $s->getDurationMinutes(), 'price' => $s->getPrice()], $items)]);
    }

    #[Route('/{_locale}/reserver', name: 'app_booking_submit', methods: ['POST'], requirements: ['_locale' => 'fr|en|ar'])]
    public function submit(Request $request, EtablissementRepository $etablissements, ServiceRepository $services, LoggerInterface $logger, UserRepository $users, BookingNotificationService $notifications, BookingReservationService $reservations, BookingPromotionService $promotions, TranslatorInterface $translator, #[Autowire(service: 'limiter.booking')] RateLimiterFactory $limiter): Response
    {
        $limit = $limiter->create($request->getClientIp() ?? 'unknown')->consume();
        if (!$limit->isAccepted()) {
            $this->addFlash('error', $translator->trans('booking.rate_limited', [], 'messages', $request->getLocale()));
            return $this->redirectToRoute('app_booking', ['_locale' => $request->getLocale()]);
        }
        if (!$this->isCsrfTokenValid('booking_submit', (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Session expirée. Veuillez réessayer.');
            return $this->redirectToRoute('app_booking', ['_locale' => $request->getLocale()]);
        }

        $establishment = $etablissements->find((int) $request->request->get('etablissement'));
        $service = $services->find((int) $request->request->get('service'));
        $employeeId = (int) $request->request->get('employee');
        $employee = $employeeId > 0 ? $users->find($employeeId) : null;
        if (!$employee instanceof User || !$employee->isActive() || !in_array('ROLE_EMPLOYEE', $employee->getRoles(), true)
            || !$establishment instanceof \App\Entity\Etablissement || !$employee->worksAt($establishment)
        ) {
            $this->addFlash('error', 'Veuillez choisir une employée disponible.');
            return $this->redirectToRoute('app_booking', ['_locale' => $request->getLocale()]);
        }
        $slotValue = (string) $request->request->get('slot');
        $slot = \DateTimeImmutable::createFromFormat('!Y-m-d H:i', $slotValue);
        $slotErrors = \DateTimeImmutable::getLastErrors();
        $customer = $this->getUser();
        $name = $customer instanceof User && trim($customer->getFullName()) !== ''
            ? trim($customer->getFullName())
            : trim((string) $request->request->get('name'));
        $phone = $customer instanceof User && trim((string) $customer->getPhone()) !== ''
            ? trim((string) $customer->getPhone())
            : trim((string) $request->request->get('phone'));
        $email = $customer instanceof User && trim((string) $customer->getEmail()) !== ''
            ? trim((string) $customer->getEmail())
            : trim((string) $request->request->get('email'));

        if (
            !$establishment?->isActive()
            || !$service?->isActive()
            || !$service->getCategory()?->isActive()
            || !$slot
            || ($slotErrors !== false && ($slotErrors['warning_count'] > 0 || $slotErrors['error_count'] > 0))
            || $slot->format('Y-m-d H:i') !== $slotValue
            || $name === ''
            || $phone === ''
            || ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL))
        ) {
            $this->addFlash('error', 'Veuillez compléter tous les champs obligatoires.');
            return $this->redirectToRoute('app_booking', ['_locale' => $request->getLocale()]);
        }

        $booking = (new Booking())
            ->setEtablissement($establishment)->setService($service)->setGuestName($name)->setGuestPhone($phone)
            ->setGuestEmail($email !== '' ? $email : null)
            ->setNotes($request->request->get('notes') ? trim((string) $request->request->get('notes')) : null)
            ->setEmployee($employee)
            ->setSlotStart($slot)->setSlotEnd($slot->modify('+'.$service->getDurationMinutes().' minutes'));
        if ($customer instanceof User) $booking->setClient($customer);

        $offerValue = trim((string) $request->request->get('offer'));
        $offerId = $offerValue === '' ? null : filter_var($offerValue, FILTER_VALIDATE_INT);
        if ($offerValue !== '' && (!is_int($offerId) || $offerId < 1)) {
            $this->addFlash('error', $translator->trans('booking.promotion_invalid', [], 'messages', $request->getLocale()));
            return $this->redirectToRoute('app_booking', ['_locale' => $request->getLocale()]);
        }
        try {
            $promotions->applyToBooking($booking, (string) $request->request->get('promo_code'), $offerId);
        } catch (\DomainException) {
            $this->addFlash('error', $translator->trans('booking.promotion_invalid', [], 'messages', $request->getLocale()));
            return $this->redirectToRoute('app_booking', ['_locale' => $request->getLocale()]);
        } catch (\InvalidArgumentException $exception) {
            $logger->error('Booking promotion could not be calculated.', ['exception' => $exception]);
            $this->addFlash('error', $translator->trans('booking.promotion_invalid', [], 'messages', $request->getLocale()));
            return $this->redirectToRoute('app_booking', ['_locale' => $request->getLocale()]);
        }

        try {
            $reservations->reserve($booking);
        } catch (\Throwable $e) {
            if (!$e instanceof \DomainException) {
                $logger->error('Booking submission failed.', ['exception' => $e]);
            }
            $this->addFlash('error', $e instanceof \DomainException ? $e->getMessage() : 'Le créneau vient d’être réservé.');
            return $this->redirectToRoute('app_booking', ['_locale' => $request->getLocale()]);
        }

        $notifications->created($booking);

        $this->addFlash('success', 'Votre demande de réservation a été enregistrée.');
        return $this->redirectToRoute('app_booking', ['_locale' => $request->getLocale()]);
    }
}
