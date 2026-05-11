<?php

declare(strict_types=1);

namespace App\GardenOffer\Application\Command;

use App\Shared\Domain\Event\AbstractIntegrationEvent;
use App\Shared\Domain\ValueObject\EventId;
use App\Shared\Infrastructure\Kafka\KafkaTopic;
use DateTimeImmutable;

final readonly class CalculatePriceCommand extends AbstractIntegrationEvent
{
    /**
     * @param array<int, string> $plants
     */
    public function __construct(
        EventId $eventId,
        string $aggregateId,
        string $correlationId,
        ?string $causationId,
        DateTimeImmutable $occurredAt,
        public int $gardenAreaM2,
        public array $plants,
    ) {
        parent::__construct($eventId, $aggregateId, $correlationId, $causationId, $occurredAt);
    }

    public function payload(): array
    {
        return [
            'gardenAreaM2' => $this->gardenAreaM2,
            'plants' => $this->plants,
        ];
    }

    public function topic(): string
    {
        return KafkaTopic::GARDEN_PRICE_CALCULATE_REQUESTED;
    }
}
