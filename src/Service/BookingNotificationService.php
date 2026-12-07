<?php

namespace App\Service;

use App\Entity\Booking;
use Psr\Log\LoggerInterface;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final class BookingNotificationService
{
    private const STATUS_LABELS = [
        'pending' => 'En attente',
        'confirmed' => 'confirmé',
        'cancelled' => 'annulé',
        'completed' => 'terminé',
    ];

    public function __construct(
        private readonly MailerInterface $mailer,
        private readonly LoggerInterface $logger,
        #[Autowire('%mailer_from%')] private readonly string $from,
    ) {}

    public function created(Booking $booking): void
    {
        $this->send(
            $booking,
            'Votre demande de rendez-vous',
            sprintf('Votre demande a bien été enregistrée pour le %s.', $booking->getSlotStart()?->format('d/m/Y à H:i')),
        );
    }

    public function statusChanged(Booking $booking): void
    {
        $status = self::STATUS_LABELS[$booking->getStatus()] ?? $booking->getStatus();
        $this->send(
            $booking,
            'Mise à jour de votre rendez-vous',
            sprintf('Le statut de votre rendez-vous du %s est maintenant : %s.', $booking->getSlotStart()?->format('d/m/Y à H:i'), $status),
        );
    }

    private function send(Booking $booking, string $subject, string $message): void
    {
        $recipient = $booking->getGuestEmail() ?: $booking->getClient()?->getEmail();
        if (!$recipient) {
            return;
        }

        try {
            $this->mailer->send((new Email())
                ->from($this->from)
                ->to($recipient)
                ->subject($subject)
                ->text($message));
        } catch (TransportExceptionInterface $exception) {
            $this->logger->error('Booking notification email could not be sent.', [
                'bookingId' => $booking->getId(),
                'status' => $booking->getStatus(),
                'exception' => $exception,
            ]);
        }
    }
}
