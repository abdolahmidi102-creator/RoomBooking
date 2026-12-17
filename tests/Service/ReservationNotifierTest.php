<?php

namespace App\Tests\Service;

use App\Entity\Reservation;
use App\Entity\Room;
use App\Entity\User;
use App\Service\ReservationNotifier;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Validator\Validation;

final class ReservationNotifierTest extends TestCase
{
    public function testCreatedRequestSendsPendingDetailsToRegisteredEmail(): void
    {
        $mailer = $this->createMock(MailerInterface::class);
        $mailer->expects(self::once())->method('send')->with(self::callback(function (Email $email): bool {
            self::assertSame('student@example.test', $email->getTo()[0]->getAddress());
            self::assertSame('no-reply@example.test', $email->getFrom()[0]->getAddress());
            self::assertStringContainsString('Status: PENDING', $email->getTextBody());
            self::assertStringContainsString('Room: Computer Lab A', $email->getTextBody());
            self::assertStringContainsString('Reservation date: 18 Dec 2026', $email->getTextBody());
            self::assertStringContainsString('Start time: 09:30', $email->getTextBody());
            self::assertStringContainsString('End time: 10:30', $email->getTextBody());
            return true;
        }));

        self::assertTrue((new ReservationNotifier($mailer, 'RoomBooking <no-reply@example.test>', 'smtp://mail.test'))->requestCreated($this->reservation()));
    }

    public function testNullTransportReportsThatNoEmailWasSent(): void
    {
        $mailer = $this->createMock(MailerInterface::class);
        $mailer->expects(self::never())->method('send');

        self::assertFalse((new ReservationNotifier($mailer, 'RoomBooking <no-reply@example.test>', 'null://null'))->requestCreated($this->reservation()));
    }

    public function testApprovedDecisionEmailContainsUpdatedStatus(): void
    {
        $mailer = $this->createMock(MailerInterface::class);
        $mailer->expects(self::once())->method('send')->with(self::callback(function (Email $email): bool {
            self::assertStringContainsString('Status: APPROVED', $email->getTextBody());
            self::assertStringContainsString('approved', strtolower($email->getTextBody()));
            return true;
        }));

        $reservation = $this->reservation()->setStatus(Reservation::APPROVED);
        self::assertTrue((new ReservationNotifier($mailer, 'RoomBooking <no-reply@example.test>', 'smtp://mail.test'))->decision($reservation));
    }

    public function testRejectedDecisionEmailContainsUpdatedStatus(): void
    {
        $mailer = $this->createMock(MailerInterface::class);
        $mailer->expects(self::once())->method('send')->with(self::callback(function (Email $email): bool {
            self::assertStringContainsString('Status: REJECTED', $email->getTextBody());
            self::assertStringContainsString('rejected', strtolower($email->getTextBody()));
            return true;
        }));

        $reservation = $this->reservation()->setStatus(Reservation::REJECTED);
        self::assertTrue((new ReservationNotifier($mailer, 'RoomBooking <no-reply@example.test>', 'smtp://mail.test'))->decision($reservation));
    }

    public function testConferenceRoomCapacityMustStayWithinFourAndTwoHundred(): void
    {
        $validator = Validation::createValidatorBuilder()->enableAttributeMapping()->getValidator();
        foreach ([4, 200] as $capacity) {
            $room = (new Room())->setName('Conference Room')->setType('Conference Room')->setCapacity($capacity);
            self::assertCount(0, $validator->validate($room));
        }
        foreach ([3, 201] as $capacity) {
            $room = (new Room())->setName('Conference Room')->setType('Conference Room')->setCapacity($capacity);
            self::assertNotEmpty($validator->validate($room));
        }
    }

    private function reservation(): Reservation
    {
        $user = (new User())->setFirstName('Student')->setLastName('Example')->setEmail('student@example.test');
        $room = (new Room())->setName('Computer Lab A')->setType('Computer Lab')->setCapacity(20);

        return (new Reservation())->setUser($user)->setRoom($room)
            ->setReservationDate(new \DateTimeImmutable('2026-12-18'))
            ->setStartTime(new \DateTimeImmutable('09:30'))->setEndTime(new \DateTimeImmutable('10:30'))
            ->setReason('Study session');
    }
}
