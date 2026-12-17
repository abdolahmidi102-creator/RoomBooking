<?php

namespace App\Tests\Repository;

use App\Entity\Reservation;
use App\Entity\Room;
use App\Entity\User;
use App\Repository\ReservationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class ReservationRepositoryTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->entityManager = static::getContainer()->get('doctrine')->getManager();
        $this->entityManager->getConfiguration()->setUseSchemaEditorApi(true);
        (new SchemaTool($this->entityManager))->createSchema($this->entityManager->getMetadataFactory()->getAllMetadata());
    }

    protected function tearDown(): void
    {
        if (isset($this->entityManager) && $this->entityManager->isOpen()) {
            (new SchemaTool($this->entityManager))->dropSchema($this->entityManager->getMetadataFactory()->getAllMetadata());
            $this->entityManager->close();
        }

        parent::tearDown();
    }

    public function testConflictCheckOnlyFindsOverlappingApprovedReservationsInTheSameRoomAndDate(): void
    {
        $user = (new User())->setFirstName('Amina')->setLastName('User')->setEmail('amina@example.test')->setPassword('hash');
        $room = (new Room())->setName('Computer Lab A')->setType('Computer Lab')->setCapacity(20);
        $otherRoom = (new Room())->setName('Computer Lab B')->setType('Computer Lab')->setCapacity(30);
        $this->entityManager->persist($user);
        $this->entityManager->persist($room);
        $this->entityManager->persist($otherRoom);
        $this->entityManager->flush();

        $date = new \DateTimeImmutable('2026-12-18');
        $approved = (new Reservation())->setUser($user)->setRoom($room)->setReservationDate($date)
            ->setStartTime(new \DateTimeImmutable('09:00'))->setEndTime(new \DateTimeImmutable('10:00'))
            ->setReason('Lab session')->setStatus(Reservation::APPROVED);
        $this->entityManager->persist($approved);
        $this->entityManager->flush();

        /** @var ReservationRepository $reservations */
        $reservations = $this->entityManager->getRepository(Reservation::class);

        self::assertTrue($reservations->hasApprovedConflict($room, $date, new \DateTimeImmutable('09:30'), new \DateTimeImmutable('10:30')));
        self::assertFalse($reservations->hasApprovedConflict($room, $date, new \DateTimeImmutable('10:00'), new \DateTimeImmutable('11:00')));
        self::assertFalse($reservations->hasApprovedConflict($otherRoom, $date, new \DateTimeImmutable('09:30'), new \DateTimeImmutable('10:30')));
        self::assertFalse($reservations->hasApprovedConflict($room, $date->modify('+1 day'), new \DateTimeImmutable('09:30'), new \DateTimeImmutable('10:30')));
        self::assertFalse($reservations->hasApprovedConflict($room, $date, new \DateTimeImmutable('09:30'), new \DateTimeImmutable('10:30'), $approved->getId()));
    }

    public function testNewReservationsStartPendingAndCanTrackTheProcessingEmployee(): void
    {
        $user = (new User())->setFirstName('Amina')->setLastName('User')->setEmail('amina@example.test')->setPassword('hash');
        $employee = (new User())->setFirstName('Omar')->setLastName('Staff')->setEmail('omar@example.test')->setPassword('hash')->setRoles(['ROLE_EMPLOYEE']);
        $room = (new Room())->setName('Meeting Room A')->setType('Meeting Room')->setCapacity(8);
        $this->entityManager->persist($user);
        $this->entityManager->persist($employee);
        $this->entityManager->persist($room);
        $this->entityManager->flush();

        $reservation = (new Reservation())->setUser($user)->setRoom($room)->setReservationDate(new \DateTimeImmutable('2026-12-18'))
            ->setStartTime(new \DateTimeImmutable('11:00'))->setEndTime(new \DateTimeImmutable('12:00'))->setReason('Planning')
            ->setStatus(Reservation::APPROVED)->setProcessedBy($employee);
        $this->entityManager->persist($reservation);
        $this->entityManager->flush();
        $this->entityManager->clear();

        $saved = $this->entityManager->getRepository(Reservation::class)->find($reservation->getId());
        self::assertSame(Reservation::APPROVED, $saved->getStatus());
        self::assertSame($employee->getId(), $saved->getProcessedBy()->getId());

        $newRequest = (new Reservation())->setUser($user)->setRoom($room)->setReservationDate(new \DateTimeImmutable('2026-12-19'))
            ->setStartTime(new \DateTimeImmutable('13:00'))->setEndTime(new \DateTimeImmutable('14:00'))->setReason('New request');
        self::assertSame(Reservation::PENDING, $newRequest->getStatus());
    }
}
