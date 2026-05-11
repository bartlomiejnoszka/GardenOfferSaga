<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Kafka;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Uid\Uuid;

/**
 * @extends ServiceEntityRepository<ProcessedKafkaMessage>
 */
final class ProcessedKafkaMessageRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ProcessedKafkaMessage::class);
    }

    public function hasProcessed(string $eventId, string $consumerGroup): bool
    {
        return null !== $this->findOneBy([
            'eventId' => $eventId,
            'consumerGroup' => $consumerGroup,
        ]);
    }

    public function markProcessed(string $eventId, string $consumerGroup): void
    {
        if ($this->hasProcessed($eventId, $consumerGroup)) {
            return;
        }

        $this->getEntityManager()->persist(new ProcessedKafkaMessage(
            Uuid::v7()->toRfc4122(),
            $eventId,
            $consumerGroup,
        ));
        $this->getEntityManager()->flush();
    }
}
