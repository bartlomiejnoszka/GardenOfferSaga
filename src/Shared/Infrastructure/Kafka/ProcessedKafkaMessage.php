<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Kafka;

use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'processed_kafka_message')]
#[ORM\UniqueConstraint(name: 'uniq_processed_kafka_message', columns: ['event_id', 'consumer_group'])]
class ProcessedKafkaMessage
{
    #[ORM\Id]
    #[ORM\Column(type: Types::GUID)]
    private string $id;

    #[ORM\Column(length: 100)]
    private string $eventId;

    #[ORM\Column(name: 'consumer_group', length: 100)]
    private string $consumerGroup;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private DateTimeImmutable $processedAt;

    public function __construct(string $id, string $eventId, string $consumerGroup)
    {
        $this->id = $id;
        $this->eventId = $eventId;
        $this->consumerGroup = $consumerGroup;
        $this->processedAt = new DateTimeImmutable();
    }
}
