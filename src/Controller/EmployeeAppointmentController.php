<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\BookingRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_EMPLOYEE')]
final class EmployeeAppointmentController extends AbstractController
{
    #[Route('/{_locale}/espace-employe/rendez-vous', name: 'app_employee_appointments', requirements: ['_locale' => 'fr|en|ar'], defaults: ['_locale' => 'fr'])]
    public function index(BookingRepository $bookings): Response
    {
        $employee = $this->getUser();
        if (!$employee instanceof User) {
            throw $this->createAccessDeniedException();
        }

        return $this->render('employee/appointments.html.twig', [
            'appointments' => $bookings->findBy(['employee' => $employee], ['slotStart' => 'ASC']),
        ]);
    }
}
