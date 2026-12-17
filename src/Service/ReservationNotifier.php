<?php

namespace App\Service;

use App\Entity\Reservation;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mime\Email;

final class ReservationNotifier
{
    public function __construct(private MailerInterface $mailer, #[Autowire('%env(MAILER_FROM)%')] private string $from, #[Autowire('%env(MAILER_DSN)%')] private string $mailerDsn) {}

    public function requestCreated(Reservation $reservation): bool
    {
        return $this->send($reservation, 'Your reservation request was submitted and is Pending.');
    }

    public function decision(Reservation $reservation): bool
    {
        if (!in_array($reservation->getStatus(), [Reservation::APPROVED, Reservation::REJECTED], true)) return false;
        return $this->send($reservation, 'Your reservation request has been '.strtolower($reservation->getStatus()).'.');
    }

    private function send(Reservation $reservation, string $message): bool
    {
        $email = $reservation->getUser()?->getEmail();
        if (!$email || trim($this->mailerDsn) === '' || str_starts_with(strtolower(trim($this->mailerDsn)), 'null://')) return false;
        try {
            $this->mailer->send((new Email())->from($this->from)->to($email)
                ->subject('Room booking request: '.ucfirst(strtolower($reservation->getStatus())))
                ->text(sprintf("%s\n\nRoom: %s\nReservation date: %s\nStart time: %s\nEnd time: %s\nStatus: %s", $message, $reservation->getRoom()->getName(), $reservation->getReservationDate()->format('d M Y'), $reservation->getStartTime()->format('H:i'), $reservation->getEndTime()->format('H:i'), $reservation->getStatus())));
            return true;
        } catch (TransportExceptionInterface) {
            return false;
        }
    }
}
