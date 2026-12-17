<?php

namespace App\Repository;

use App\Entity\Reservation;
use App\Entity\Room;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Reservation> */
class ReservationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry) { parent::__construct($registry, Reservation::class); }

    public function hasApprovedConflict(Room $room, \DateTimeImmutable $date, \DateTimeImmutable $start, \DateTimeImmutable $end, ?int $excludeId = null): bool
    {
        $qb = $this->createQueryBuilder('r')->select('COUNT(r.id)')
            ->andWhere('r.room = :room')->andWhere('r.reservationDate = :date')
            ->andWhere('r.status = :status')->andWhere('r.startTime < :end')->andWhere('r.endTime > :start')
            ->setParameter('room', $room)->setParameter('date', $date->setTime(0, 0), Types::DATE_IMMUTABLE)
            ->setParameter('status', Reservation::APPROVED)->setParameter('start', $start, Types::TIME_IMMUTABLE)->setParameter('end', $end, Types::TIME_IMMUTABLE);
        if ($excludeId !== null) $qb->andWhere('r.id != :exclude')->setParameter('exclude', $excludeId);
        return (int) $qb->getQuery()->getSingleScalarResult() > 0;
    }

    public function findForCalendar(?\DateTimeImmutable $from = null, ?\DateTimeImmutable $to = null): array
    {
        $qb = $this->createQueryBuilder('r')->join('r.room', 'room')->addSelect('room')->join('r.user', 'u')->addSelect('u')
            ->andWhere('r.status = :status')->setParameter('status', Reservation::APPROVED)->orderBy('r.reservationDate')->addOrderBy('r.startTime');
        if ($from) $qb->andWhere('r.reservationDate >= :from')->setParameter('from', $from->setTime(0, 0), Types::DATE_IMMUTABLE);
        if ($to) $qb->andWhere('r.reservationDate <= :to')->setParameter('to', $to->setTime(0, 0), Types::DATE_IMMUTABLE);
        return $qb->getQuery()->getResult();
    }

    public function findUpcomingForRoom(\App\Entity\Room $room, \DateTimeImmutable $today): array
    {
        return $this->createQueryBuilder('r')->andWhere('r.room = :room')->andWhere('r.status = :status')->andWhere('r.reservationDate >= :today')
            ->setParameter('room', $room)->setParameter('status', Reservation::APPROVED)->setParameter('today', $today->setTime(0, 0), Types::DATE_IMMUTABLE)
            ->orderBy('r.reservationDate', 'ASC')->addOrderBy('r.startTime', 'ASC')->getQuery()->getResult();
    }

    public function findApprovedBetween(\DateTimeImmutable $from, \DateTimeImmutable $to): array
    {
        return $this->createQueryBuilder('r')->andWhere('r.status = :status')->andWhere('r.reservationDate >= :from')->andWhere('r.reservationDate < :to')
            ->setParameter('status', Reservation::APPROVED)->setParameter('from', $from->setTime(0, 0), Types::DATE_IMMUTABLE)->setParameter('to', $to->setTime(0, 0), Types::DATE_IMMUTABLE)
            ->getQuery()->getResult();
    }
}
