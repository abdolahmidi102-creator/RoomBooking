<?php

namespace App\Controller;

use App\Entity\Room;
use App\Repository\ReservationRepository;
use App\Repository\RoomRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class RoomController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function home(): Response { return $this->redirectToRoute('app_rooms'); }

    #[Route('/rooms', name: 'app_rooms', methods: ['GET'])]
    public function index(Request $request, RoomRepository $rooms): Response
    {
        return $this->render('room/index.html.twig', ['rooms' => $rooms->search($request->query->get('q'), $request->query->get('type')), 'types' => $rooms->findTypes(), 'query' => $request->query->get('q', ''), 'selectedType' => $request->query->get('type', '')]);
    }

    #[Route('/rooms/new', name: 'room_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em, ValidatorInterface $validator): Response
    {
        $this->denyAccessUnlessGranted('ROLE_EMPLOYEE');
        return $this->editForm($request, new Room(), $em, $validator, 'Add a room', 'room_new');
    }

    #[Route('/rooms/{id}', name: 'room_show', requirements: ['id' => '\\d+'], methods: ['GET'])]
    public function show(int $id, RoomRepository $rooms, ReservationRepository $reservations): Response
    {
        $room = $rooms->find($id) ?? throw $this->createNotFoundException();
        $today = new \DateTimeImmutable('today');
        return $this->render('room/show.html.twig', ['room' => $room, 'upcoming' => $reservations->findUpcomingForRoom($room, $today)]);
    }

    #[Route('/rooms/{id}/edit', name: 'room_edit', requirements: ['id' => '\\d+'], methods: ['GET', 'POST'])]
    public function edit(int $id, Request $request, RoomRepository $rooms, EntityManagerInterface $em, ValidatorInterface $validator): Response
    {
        $this->denyAccessUnlessGranted('ROLE_EMPLOYEE');
        return $this->editForm($request, $rooms->find($id) ?? throw $this->createNotFoundException(), $em, $validator, 'Edit room', 'room_edit', ['id' => $id]);
    }

    #[Route('/rooms/{id}/delete', name: 'room_delete', requirements: ['id' => '\\d+'], methods: ['POST'])]
    public function delete(int $id, Request $request, RoomRepository $rooms, EntityManagerInterface $em, ReservationRepository $reservations): Response
    {
        $this->denyAccessUnlessGranted('ROLE_EMPLOYEE');
        $room = $rooms->find($id) ?? throw $this->createNotFoundException();
        if (!$this->isCsrfTokenValid('delete-room-'.$id, (string) $request->request->get('_token'))) throw $this->createAccessDeniedException();
        if ($reservations->count(['room' => $room]) > 0) $this->addFlash('error', 'This room has reservation records and cannot be deleted.');
        else { $em->remove($room); $em->flush(); $this->addFlash('success', 'Room deleted.'); }
        return $this->redirectToRoute('app_rooms');
    }

    private function editForm(Request $request, Room $room, EntityManagerInterface $em, ValidatorInterface $validator, string $title, string $route, array $routeParams = []): Response
    {
        $data = $request->request->all(); $errors = [];
        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('room-form', (string) ($data['_token'] ?? ''))) $errors[] = 'Your form expired. Please try again.';
            $room->setName((string) ($data['name'] ?? ''))->setType((string) ($data['type'] ?? ''))->setCapacity((int) ($data['capacity'] ?? 0))->setDescription((string) ($data['description'] ?? ''))->setEquipment((string) ($data['equipment'] ?? ''));
            foreach ($validator->validate($room) as $violation) $errors[] = $violation->getMessage();
            if (!$errors) {
                $em->persist($room); $em->flush(); $this->addFlash('success', 'Room saved.');
                return $this->redirectToRoute('room_show', ['id' => $room->getId()]);
            }
        } else {
            $data = ['name' => $room->getName(), 'type' => $room->getType(), 'capacity' => $room->getCapacity(), 'description' => $room->getDescription(), 'equipment' => $room->getEquipment()];
        }
        return $this->render('room/form.html.twig', ['room' => $room, 'title' => $title, 'route' => $route, 'routeParams' => $routeParams, 'errors' => array_unique($errors), 'data' => $data]);
    }
}
