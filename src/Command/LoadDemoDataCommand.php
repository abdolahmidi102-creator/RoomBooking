<?php

namespace App\Command;

use App\Entity\Reservation;
use App\Entity\Room;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\Question;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(name: 'app:load-demo-data', description: 'Create fictitious RoomBooking accounts, rooms, and example reservations.')]
final class LoadDemoDataCommand extends Command
{
    public function __construct(private EntityManagerInterface $em, private UserPasswordHasherInterface $hasher) { parent::__construct(); }

    protected function configure(): void
    {
        $this->addOption('rooms-only', null, InputOption::VALUE_NONE, 'Add or update demo rooms without changing accounts or reservations.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        if ($input->getOption('rooms-only')) {
            $this->seedRooms();
            $this->em->flush();
            $io->success('Demo rooms are ready. Existing accounts and reservations were left unchanged.');
            return Command::SUCCESS;
        }

        $question = new Question('Set the shared demo password (at least 12 characters): ');
        $question->setHidden(true); $question->setHiddenFallback(false);
        $password = (string) $io->askQuestion($question);
        if (strlen($password) < 12) { $io->error('The demo password must contain at least 12 characters.'); return Command::FAILURE; }

        $accountSpecs = [
            ['Alex', 'Morgan', 'alex.morgan@example.test', ['ROLE_USER']],
            ['Jamie', 'Lee', 'jamie.lee@example.test', ['ROLE_EMPLOYEE']],
            ['Sam', 'Taylor', 'sam.taylor@example.test', ['ROLE_ADMIN']],
        ];
        $accounts = [];
        foreach ($accountSpecs as [$first, $last, $email, $roles]) {
            $user = $this->em->getRepository(User::class)->findOneBy(['email' => $email]) ?? new User();
            $user->setFirstName($first)->setLastName($last)->setEmail($email)->setRoles($roles)->setPassword($this->hasher->hashPassword($user, $password));
            $this->em->persist($user); $accounts[$email] = $user;
        }
        $rooms = $this->seedRooms();
        $this->em->flush();

        $today = new \DateTimeImmutable('today');
        $reservationSpecs = [
            ['Cedar meeting room', 1, '09:00', '10:00', 'Project kickoff', Reservation::PENDING, null],
            ['Quiet studio', 2, '10:00', '11:00', 'Design review', Reservation::APPROVED, 'jamie.lee@example.test'],
            ['North workshop', 3, '14:00', '15:00', 'Planning session', Reservation::REJECTED, 'sam.taylor@example.test'],
            ['Cedar meeting room', 4, '13:00', '14:00', 'Team retrospective', Reservation::APPROVED, 'jamie.lee@example.test'],
        ];
        foreach ($reservationSpecs as [$roomName, $dayOffset, $startText, $endText, $reason, $status, $processorEmail]) {
            $user = $accounts['alex.morgan@example.test'];
            $date = $today->modify(sprintf('+%d days', $dayOffset));
            $reservation = $this->em->getRepository(Reservation::class)->findOneBy(['user' => $user, 'reason' => $reason]);
            if (!$reservation) $reservation = new Reservation();
            $start = \DateTimeImmutable::createFromFormat('!H:i', $startText);
            $end = \DateTimeImmutable::createFromFormat('!H:i', $endText);
            $reservation->setUser($user)->setRoom($rooms[$roomName])->setReservationDate($date)->setStartTime($start)->setEndTime($end)->setReason($reason)->setStatus($status)->setProcessedBy($processorEmail ? $accounts[$processorEmail] : null);
            $this->em->persist($reservation);
        }
        $this->em->flush();
        $io->success('Demo data is ready. Accounts: alex.morgan@example.test (user), jamie.lee@example.test (employee), sam.taylor@example.test (admin).');
        $io->note('All three accounts use the password you entered. Change it before sharing a non-local installation.');
        return Command::SUCCESS;
    }

    /** @return array<string, Room> */
    private function seedRooms(): array
    {
        $roomSpecs = [
            ['Cedar meeting room', 'Meeting Room', 8, 'A bright room for focused team sessions.', 'Video display, whiteboard, conference phone'],
            ['North workshop', 'Workshop', 16, 'Flexible tables and plenty of room to collaborate.', 'Movable tables, whiteboards'],
            ['Quiet studio', 'Study room', 4, 'A calm room for interviews and small project groups.', 'Quiet work desks'],
            ['Garden Classroom', 'Classroom', 32, 'A teaching room with flexible seating and clear sightlines.', 'Projector, projection screen, whiteboard, lectern'],
            ['Forum Conference Hall', 'Conference Room', 120, 'A large conference room for lectures and events.', 'Stage, projector, microphones, video conferencing'],
            ['Boardroom North', 'Conference Room', 12, 'A compact boardroom for small formal meetings.', 'Conference display, video conferencing, whiteboard'],
            ['Computer Lab A', 'Computer Lab', 20, 'A practical lab for small software classes.', '20 computers, instructor station, projector'],
            ['Computer Lab B', 'Computer Lab', 30, 'A larger lab for hands-on group training.', '30 computers, instructor station, projector'],
            ['Open Coworking', 'Coworking Space', 24, 'Shared desks with room for quiet individual work.', '24 desks, Wi-Fi, power outlets, printer'],
            ['Console Gaming Lounge', 'Gaming Room', 6, 'A relaxed console room for small groups.', 'Consoles, large screens, controllers'],
            ['PC Gaming Room', 'Gaming Room', 10, 'A gaming space for competitive group sessions.', 'Gaming PCs, consoles, monitors, headsets'],
            ['Private Gym Studio', 'Private Gym', 4, 'A private fitness space for individual and small-group training.', 'Treadmill, weights, exercise mats'],
            ['Private Gym Suite', 'Private Gym', 8, 'A larger private gym for small group workouts.', 'Weight racks, bikes, mats, mirrors'],
        ];
        $rooms = [];
        foreach ($roomSpecs as [$name, $type, $capacity, $description, $equipment]) {
            $room = $this->em->getRepository(Room::class)->findOneBy(['name' => $name]) ?? new Room();
            $room->setName($name)->setType($type)->setCapacity($capacity)->setDescription($description)->setEquipment($equipment);
            $this->em->persist($room); $rooms[$name] = $room;
        }
        return $rooms;
    }
}
