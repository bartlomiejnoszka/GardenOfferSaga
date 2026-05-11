<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Kafka;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<OutboxMessage>
 */
final class OutboxMessageRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, OutboxMessage::class);
    }

    public function save(OutboxMessage $message): void
    {
        $this->getEntityManager()->persist($message);
        $this->getEntityManager()->flush();
    }

    /**
     * @return array<int, OutboxMessage>
     */
    public function pending(int $limit): array
    {
        return $this->createQueryBuilder('message')
            ->andWhere('message.status = :status')
            ->setParameter('status', 'pending')
            ->orderBy('message.createdAt', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}
