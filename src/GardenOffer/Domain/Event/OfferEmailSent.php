<?php

declare(strict_types=1);

namespace App\GardenOffer\Domain\Event;

use App\Shared\Domain\Event\AbstractIntegrationEvent;
use App\Shared\Domain\ValueObject\EventId;
use App\Shared\Infrastructure\Kafka\KafkaTopic;
use DateTimeImmutable;

final readonly class OfferEmailSent extends AbstractIntegrationEvent
{
    public function __construct(
        EventId $eventId,
        string $aggregateId,
        string $correlationId,
        ?string $causationId,
        DateTimeImmutable $occurredAt,
        public string $emailLogPath,
    ) {
        parent::__construct($eventId, $aggregateId, $correlationId, $causationId, $occurredAt);
    }

    public function payload(): array
    {
        return ['emailLogPath' => $this->emailLogPath];
    }

    public function topic(): string
    {
        return KafkaTopic::GARDEN_EMAIL_SENT;
    }
}
