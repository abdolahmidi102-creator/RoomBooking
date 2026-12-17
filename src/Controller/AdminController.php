<?php

namespace App\Controller;

use App\Entity\Reservation;
use App\Entity\Room;
use App\Entity\User;
use App\Repository\ReservationRepository;
use App\Repository\RoomRepository;
use App\Repository\UserRepository;
use App\Service\ReservationNotifier;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/admin')]
final class AdminController extends AbstractController
{
    #[Route('', name: 'admin_dashboard', methods: ['GET'])]
    public function dashboard(EntityManagerInterface $em, ReservationRepository $reservations): Response
    {
        $repo = $em->getRepository(Reservation::class);
        $counts = [];
        foreach ([Reservation::PENDING, Reservation::APPROVED, Reservation::REJECTED] as $status) $counts[$status] = $repo->count(['status' => $status]);
        $totalRooms = $em->getRepository(Room::class)->count([]);
        $monthStart = new \DateTimeImmutable('first day of this month');
        $nextMonth = $monthStart->modify('first day of next month');
        $durationSeconds = 0;
        foreach ($reservations->findApprovedBetween($monthStart, $nextMonth) as $booking) $durationSeconds += $booking->getEndTime()->getTimestamp() - $booking->getStartTime()->getTimestamp();
        $monthlyCapacitySeconds = max(1, $totalRooms * (int) $monthStart->format('t') * 12 * 3600);
        $processedBy = $em->createQuery('SELECT u.firstName, u.lastName, COUNT(r.id) AS decisions FROM App\\Entity\\Reservation r JOIN r.processedBy u WHERE r.status != :pending GROUP BY u.id, u.firstName, u.lastName ORDER BY decisions DESC')->setParameter('pending', Reservation::PENDING)->getResult();
        $popularRooms = $em->createQuery('SELECT room.name, COUNT(r.id) AS bookings FROM App\\Entity\\Reservation r JOIN r.room room WHERE r.status = :approved GROUP BY room.id, room.name ORDER BY bookings DESC')->setParameter('approved', Reservation::APPROVED)->setMaxResults(5)->getResult();
        $recent = $repo->findBy(['status' => [Reservation::APPROVED, Reservation::REJECTED]], ['createdAt' => 'DESC'], 8);
        return $this->render('admin/dashboard.html.twig', ['counts' => $counts, 'totalRooms' => $totalRooms, 'occupancy' => min(100, (int) round($durationSeconds / $monthlyCapacitySeconds * 100)), 'processedBy' => $processedBy, 'popularRooms' => $popularRooms, 'recent' => $recent]);
    }

    #[Route('/users', name: 'admin_users', methods: ['GET', 'POST'])]
    public function users(Request $request, UserRepository $users, EntityManagerInterface $em, UserPasswordHasherInterface $hasher, ValidatorInterface $validator): Response
    {
        $errors = []; $data = [];
        if ($request->isMethod('POST')) {
            $data = $request->request->all();
            if (!$this->isCsrfTokenValid('admin-user', (string) ($data['_token'] ?? ''))) $errors[] = 'Your form expired. Please try again.';
            $user = (new User())->setFirstName((string) ($data['firstName'] ?? ''))->setLastName((string) ($data['lastName'] ?? ''))->setEmail((string) ($data['email'] ?? ''));
            $role = (string) ($data['role'] ?? 'ROLE_USER'); $password = (string) ($data['password'] ?? '');
            if (!in_array($role, ['ROLE_USER', 'ROLE_EMPLOYEE', 'ROLE_ADMIN'], true)) $errors[] = 'Select a valid account role.';
            if (strlen($password) < 12) $errors[] = 'Set an initial password of at least 12 characters.';
            if ($users->findOneBy(['email' => $user->getEmail()])) $errors[] = 'An account already uses that email address.';
            foreach ($validator->validate($user) as $violation) $errors[] = $violation->getMessage();
            if (!$errors) {
                $user->setRoles([$role])->setPassword($hasher->hashPassword($user, $password)); $em->persist($user); $em->flush();
                $this->addFlash('success', 'Account created.'); return $this->redirectToRoute('admin_users');
            }
        }
        return $this->render('admin/users.html.twig', ['users' => $users->findStaffAndUsers(), 'errors' => array_unique($errors), 'data' => $data]);
    }

    #[Route('/users/{id}/edit', name: 'admin_user_edit', requirements: ['id' => '\\d+'], methods: ['GET', 'POST'])]
    public function editUser(int $id, Request $request, UserRepository $users, EntityManagerInterface $em, UserPasswordHasherInterface $hasher, ValidatorInterface $validator): Response
    {
        $user = $users->find($id) ?? throw $this->createNotFoundException();
        $errors = []; $data = [];
        if ($request->isMethod('POST')) {
            $data = $request->request->all();
            if (!$this->isCsrfTokenValid('edit-user-'.$id, (string) ($data['_token'] ?? ''))) $errors[] = 'Your form expired. Please try again.';
            $user->setFirstName((string) ($data['firstName'] ?? ''))->setLastName((string) ($data['lastName'] ?? ''))->setEmail((string) ($data['email'] ?? ''));
            $role = (string) ($data['role'] ?? 'ROLE_USER');
            if (!in_array($role, ['ROLE_USER', 'ROLE_EMPLOYEE', 'ROLE_ADMIN'], true)) $errors[] = 'Select a valid account role.';
            if ($user === $this->getUser() && $role !== 'ROLE_ADMIN') $errors[] = 'You cannot remove your own administrator access.';
            $existing = $users->findOneBy(['email' => $user->getEmail()]);
            if ($existing && $existing->getId() !== $user->getId()) $errors[] = 'Another account already uses that email address.';
            foreach ($validator->validate($user) as $violation) $errors[] = $violation->getMessage();
            $password = (string) ($data['password'] ?? '');
            if ($password !== '' && strlen($password) < 12) $errors[] = 'A new password must contain at least 12 characters.';
            if (!$errors) {
                $user->setRoles([$role]);
                if ($password !== '') $user->setPassword($hasher->hashPassword($user, $password));
                $em->flush(); $this->addFlash('success', 'Account updated.'); return $this->redirectToRoute('admin_users');
            }
        } else {
            $data = ['firstName' => $user->getFirstName(), 'lastName' => $user->getLastName(), 'email' => $user->getEmail(), 'role' => in_array('ROLE_ADMIN', $user->getRoles(), true) ? 'ROLE_ADMIN' : (in_array('ROLE_EMPLOYEE', $user->getRoles(), true) ? 'ROLE_EMPLOYEE' : 'ROLE_USER')];
        }
        return $this->render('admin/user_edit.html.twig', ['account' => $user, 'errors' => array_unique($errors), 'data' => $data]);
    }

    #[Route('/users/{id}/delete', name: 'admin_user_delete', requirements: ['id' => '\\d+'], methods: ['POST'])]
    public function deleteUser(int $id, Request $request, UserRepository $users, EntityManagerInterface $em): Response
    {
        $user = $users->find($id) ?? throw $this->createNotFoundException();
        if ($user === $this->getUser()) { $this->addFlash('error', 'You cannot remove your own administrator account.'); return $this->redirectToRoute('admin_users'); }
        if (!$this->isCsrfTokenValid('delete-user-'.$id, (string) $request->request->get('_token'))) throw $this->createAccessDeniedException();
        $em->remove($user); $em->flush(); $this->addFlash('success', 'Account and its reservations were deleted.');
        return $this->redirectToRoute('admin_users');
    }

    #[Route('/reservations', name: 'admin_reservations', methods: ['GET'])]
    public function reservations(ReservationRepository $reservations): Response
    {
        return $this->render('admin/reservations.html.twig', ['reservations' => $reservations->findBy([], ['reservationDate' => 'DESC', 'startTime' => 'DESC'])]);
    }

    #[Route('/reservations/{id}/status', name: 'admin_reservation_status', requirements: ['id' => '\\d+'], methods: ['POST'])]
    public function status(int $id, Request $request, ReservationRepository $reservations, EntityManagerInterface $em, ReservationNotifier $notifier): Response
    {
        $reservation = $reservations->find($id) ?? throw $this->createNotFoundException(); $status = (string) $request->request->get('status');
        if (!$this->isCsrfTokenValid('admin-status-'.$id, (string) $request->request->get('_token'))) throw $this->createAccessDeniedException();
        if (!in_array($status, [Reservation::PENDING, Reservation::APPROVED, Reservation::REJECTED], true)) throw $this->createNotFoundException();
        $previousStatus = $reservation->getStatus();
        if ($status === Reservation::APPROVED) {
            $connection = $em->getConnection(); $connection->beginTransaction();
            try {
                $em->lock($reservation->getRoom(), LockMode::PESSIMISTIC_WRITE);
                if ($reservations->hasApprovedConflict($reservation->getRoom(), $reservation->getReservationDate(), $reservation->getStartTime(), $reservation->getEndTime(), $id)) {
                    $connection->rollBack(); $this->addFlash('error', 'That room and time are already approved.'); return $this->redirectToRoute('admin_reservations');
                }
                $reservation->setStatus($status)->setProcessedBy($this->getUser()); $em->flush(); $connection->commit();
            } catch (\Throwable $exception) { if ($connection->isTransactionActive()) $connection->rollBack(); throw $exception; }
        } else { $reservation->setStatus($status)->setProcessedBy($status === Reservation::PENDING ? null : $this->getUser()); $em->flush(); }
        if ($status !== $previousStatus && in_array($status, [Reservation::APPROVED, Reservation::REJECTED], true) && !$notifier->decision($reservation)) {
            $this->addFlash('warning', 'The status was saved, but its email could not be sent. Check the MAILER_DSN setting.');
        }
        $this->addFlash('success', 'Reservation updated.'); return $this->redirectToRoute('admin_reservations');
    }

    #[Route('/reservations/{id}/delete', name: 'admin_reservation_delete', requirements: ['id' => '\\d+'], methods: ['POST'])]
    public function deleteReservation(int $id, Request $request, ReservationRepository $reservations, EntityManagerInterface $em): Response
    {
        $reservation = $reservations->find($id) ?? throw $this->createNotFoundException();
        if (!$this->isCsrfTokenValid('delete-reservation-'.$id, (string) $request->request->get('_token'))) throw $this->createAccessDeniedException();
        $em->remove($reservation); $em->flush(); $this->addFlash('success', 'Reservation removed.');
        return $this->redirectToRoute('admin_reservations');
    }
}
