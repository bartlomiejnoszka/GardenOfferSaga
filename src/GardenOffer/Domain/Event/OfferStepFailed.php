<?php

declare(strict_types=1);

namespace App\GardenOffer\Domain\Event;

use App\GardenOffer\Domain\Enum\GardenOfferSagaStep;
use App\Shared\Domain\Event\AbstractIntegrationEvent;
use App\Shared\Domain\ValueObject\EventId;
use App\Shared\Infrastructure\Kafka\KafkaTopic;
use DateTimeImmutable;

final readonly class OfferStepFailed extends AbstractIntegrationEvent
{
    public function __construct(
        EventId $eventId,
        string $aggregateId,
        string $correlationId,
        ?string $causationId,
        DateTimeImmutable $occurredAt,
        public GardenOfferSagaStep $failedStep,
        public string $reason,
    ) {
        parent::__construct($eventId, $aggregateId, $correlationId, $causationId, $occurredAt);
    }

    public function payload(): array
    {
        return [
            'failedStep' => $this->failedStep->value,
            'reason' => $this->reason,
        ];
    }

    public function topic(): string
    {
        return KafkaTopic::GARDEN_OFFER_FAILED;
    }
}
