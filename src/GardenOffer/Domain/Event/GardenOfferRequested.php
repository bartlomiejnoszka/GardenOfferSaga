<?php

declare(strict_types=1);

namespace App\GardenOffer\Domain\Event;

use App\Shared\Domain\Event\AbstractIntegrationEvent;
use App\Shared\Infrastructure\Kafka\KafkaTopic;

final readonly class GardenOfferRequested extends AbstractIntegrationEvent
{
    public function __construct(
        \App\Shared\Domain\ValueObject\EventId $eventId,
        string $aggregateId,
        string $correlationId,
        ?string $causationId,
        \DateTimeImmutable $occurredAt,
        public string $customerEmail,
        public int $gardenAreaM2,
        public string $sunExposure,
        public string $soilType,
        public string $style,
    ) {
        parent::__construct($eventId, $aggregateId, $correlationId, $causationId, $occurredAt);
    }

    public function payload(): array
    {
        return [
            'customerEmail' => $this->customerEmail,
            'gardenAreaM2' => $this->gardenAreaM2,
            'sunExposure' => $this->sunExposure,
            'soilType' => $this->soilType,
            'style' => $this->style,
        ];
    }

    public function topic(): string
    {
        return KafkaTopic::GARDEN_OFFER_REQUESTED;
    }
}
