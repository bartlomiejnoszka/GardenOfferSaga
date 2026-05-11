<?php

declare(strict_types=1);

namespace App\GardenOffer\Application\Command;

use App\Shared\Domain\Event\AbstractIntegrationEvent;
use App\Shared\Domain\ValueObject\EventId;
use App\Shared\Infrastructure\Kafka\KafkaTopic;
use DateTimeImmutable;

final readonly class GenerateOfferPdfCommand extends AbstractIntegrationEvent
{
    public function __construct(
        EventId $eventId,
        string $aggregateId,
        string $correlationId,
        ?string $causationId,
        DateTimeImmutable $occurredAt,
    ) {
        parent::__construct($eventId, $aggregateId, $correlationId, $causationId, $occurredAt);
    }

    public function payload(): array
    {
        return [];
    }

    public function topic(): string
    {
        return KafkaTopic::GARDEN_OFFER_PDF_GENERATE_REQUESTED;
    }
}
