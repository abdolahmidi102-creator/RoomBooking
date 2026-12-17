<?php

namespace App\Controller;

use App\Entity\Reservation;
use App\Repository\ReservationRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use App\Service\ReservationNotifier;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/employee')]
final class EmployeeController extends AbstractController
{
    #[Route('/reservations', name: 'employee_reservations', methods: ['GET'])]
    public function reservations(ReservationRepository $reservations): Response
    {
        return $this->render('employee/reservations.html.twig', ['reservations' => $reservations->findBy([], ['reservationDate' => 'ASC', 'startTime' => 'ASC'])]);
    }

    #[Route('/reservations/{id}/decision', name: 'employee_decision', requirements: ['id' => '\\d+'], methods: ['POST'])]
    public function decide(int $id, Request $request, ReservationRepository $reservations, EntityManagerInterface $em, ReservationNotifier $notifier): Response
    {
        $reservation = $reservations->find($id) ?? throw $this->createNotFoundException();
        $decision = (string) $request->request->get('decision');
        if (!$this->isCsrfTokenValid('decision-'.$id, (string) $request->request->get('_token'))) throw $this->createAccessDeniedException();
        if (!in_array($decision, [Reservation::APPROVED, Reservation::REJECTED], true)) throw $this->createNotFoundException();
        if ($reservation->getStatus() !== Reservation::PENDING) {
            $this->addFlash('error', 'Only pending requests can be decided here.');
            return $this->redirectToRoute('employee_reservations');
        }

        $connection = $em->getConnection(); $connection->beginTransaction();
        try {
            // Serialize approval decisions for a room so two concurrent requests cannot both take the same slot.
            $em->lock($reservation->getRoom(), LockMode::PESSIMISTIC_WRITE);
            if ($decision === Reservation::APPROVED && $reservations->hasApprovedConflict($reservation->getRoom(), $reservation->getReservationDate(), $reservation->getStartTime(), $reservation->getEndTime(), $id)) {
                $connection->rollBack();
                $this->addFlash('error', 'This slot was approved for another request while this one was waiting.');
                return $this->redirectToRoute('employee_reservations');
            }
            $reservation->setStatus($decision)->setProcessedBy($this->getUser());
            $em->flush(); $connection->commit();
        } catch (\Throwable $exception) {
            if ($connection->isTransactionActive()) $connection->rollBack();
            throw $exception;
        }

        $emailSent = $notifier->decision($reservation);
        $this->addFlash('success', 'Reservation decision saved.');
        if (!$emailSent) $this->addFlash('warning', 'The decision was saved, but its email could not be sent. Check the MAILER_DSN setting.');
        return $this->redirectToRoute('employee_reservations');
    }
}
