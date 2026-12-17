<?php

namespace App\Controller;

use App\Entity\Reservation;
use App\Entity\Room;
use App\Entity\User;
use App\Repository\ReservationRepository;
use App\Repository\RoomRepository;
use App\Service\ReservationNotifier;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class ReservationController extends AbstractController
{
    #[Route('/rooms/{id}/reserve', name: 'reservation_new', requirements: ['id' => '\\d+'], methods: ['GET', 'POST'])]
    public function new(int $id, Request $request, RoomRepository $rooms, ReservationRepository $reservations, EntityManagerInterface $em, ValidatorInterface $validator, ReservationNotifier $notifier): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');
        /** @var User $user */ $user = $this->getUser();
        $room = $rooms->find($id) ?? throw $this->createNotFoundException();
        $data = $request->request->all(); $errors = [];
        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('reservation-'.$id, (string) ($data['_token'] ?? ''))) $errors[] = 'Your form expired. Please try again.';
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', (string) ($data['reservationDate'] ?? ''));
            $start = \DateTimeImmutable::createFromFormat('!H:i', (string) ($data['startTime'] ?? ''));
            $end = \DateTimeImmutable::createFromFormat('!H:i', (string) ($data['endTime'] ?? ''));
            $reservation = (new Reservation())->setRoom($room)->setUser($user)->setReservationDate($date ?: null)->setStartTime($start ?: null)->setEndTime($end ?: null)->setReason((string) ($data['reason'] ?? ''));
            if (!$date || $date < new \DateTimeImmutable('today')) $errors[] = 'Choose today or a future date.';
            if (!$start || !$end || $end <= $start) $errors[] = 'The end time must be later than the start time.';
            foreach ($validator->validate($reservation) as $violation) $errors[] = $violation->getMessage();
            if (!$errors && $reservations->hasApprovedConflict($room, $date, $start, $end)) $errors[] = 'That room already has an approved reservation during this time.';
            if (!$errors) {
                $em->persist($reservation); $em->flush();
                $this->addFlash('success', 'Your request was submitted and is waiting for review.');
                if (!$notifier->requestCreated($reservation)) $this->addFlash('warning', 'The request was saved, but its confirmation email could not be sent. Check the MAILER_DSN setting.');
                return $this->redirectToRoute('reservation_mine');
            }
        }
        return $this->render('reservation/form.html.twig', ['room' => $room, 'errors' => array_unique($errors), 'data' => $data]);
    }

    #[Route('/reservations/mine', name: 'reservation_mine', methods: ['GET'])]
    public function mine(ReservationRepository $reservations): Response
    {
        return $this->render('reservation/mine.html.twig', ['reservations' => $reservations->findBy(['user' => $this->getUser()], ['reservationDate' => 'DESC', 'startTime' => 'DESC'])]);
    }

    #[Route('/calendar', name: 'app_calendar', methods: ['GET'])]
    public function calendar(Request $request, ReservationRepository $reservations): Response
    {
        $month = \DateTimeImmutable::createFromFormat('!Y-m', (string) $request->query->get('month', date('Y-m'))) ?: new \DateTimeImmutable('first day of this month');
        $from = $month->modify('first day of this month'); $to = $from->modify('last day of this month');
        return $this->render('reservation/calendar.html.twig', ['reservations' => $reservations->findForCalendar($from, $to), 'month' => $from, 'previous' => $from->modify('-1 month'), 'next' => $from->modify('+1 month')]);
    }
}
