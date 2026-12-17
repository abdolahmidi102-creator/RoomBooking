<?php

namespace App\Service;

use App\Entity\Reservation;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

final class ReservationNotifier
{
    public function __construct(private MailerInterface $mailer) {}

    public function decision(Reservation $reservation): void
    {
        if (!$reservation->getUser()?->getEmail() || $reservation->getStatus() === Reservation::PENDING) return;
        try {
            $this->mailer->send((new Email())
                ->to($reservation->getUser()->getEmail())
                ->subject('Room booking request '.strtolower($reservation->getStatus()))
                ->text(sprintf("Your request for %s on %s from %s to %s was %s.", $reservation->getRoom()->getName(), $reservation->getReservationDate()->format('d M Y'), $reservation->getStartTime()->format('H:i'), $reservation->getEndTime()->format('H:i'), strtolower($reservation->getStatus()))));
        } catch (\Throwable) {
            // Mail delivery can be enabled later without blocking booking decisions.
        }
    }
}
