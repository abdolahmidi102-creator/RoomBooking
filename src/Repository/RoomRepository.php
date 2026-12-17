<?php

namespace App\Repository;

use App\Entity\Room;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Room> */
class RoomRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry) { parent::__construct($registry, Room::class); }
    public function search(?string $query, ?string $type): array
    {
        $qb = $this->createQueryBuilder('r')->orderBy('r.name', 'ASC');
        if ($query !== null && trim($query) !== '') $qb->andWhere('LOWER(r.name) LIKE :query')->setParameter('query', '%'.strtolower(trim($query)).'%');
        if ($type !== null && trim($type) !== '') $qb->andWhere('r.type = :type')->setParameter('type', trim($type));
        return $qb->getQuery()->getResult();
    }
    public function findTypes(): array { return $this->createQueryBuilder('r')->select('DISTINCT r.type')->orderBy('r.type')->getQuery()->getSingleColumnResult(); }
}
