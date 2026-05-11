<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Kafka;

use App\GardenOffer\Application\Command\CalculatePriceCommand;
use App\GardenOffer\Application\Command\CreateGardenProjectCommand;
use App\GardenOffer\Application\Command\GenerateOfferPdfCommand;
use App\GardenOffer\Application\Command\ProposePlantsCommand;
use App\GardenOffer\Application\Command\SendOfferEmailCommand;
use App\GardenOffer\Domain\Enum\GardenOfferSagaStep;
use App\GardenOffer\Domain\Event\GardenOfferCompleted;
use App\GardenOffer\Domain\Event\GardenOfferRequested;
use App\GardenOffer\Domain\Event\GardenProjectCreated;
use App\GardenOffer\Domain\Event\OfferEmailSent;
use App\GardenOffer\Domain\Event\OfferPdfGenerated;
use App\GardenOffer\Domain\Event\OfferStepFailed;
use App\GardenOffer\Domain\Event\PlantsProposed;
use App\GardenOffer\Domain\Event\PriceCalculated;
use App\Shared\Domain\Event\IntegrationEvent;
use App\Shared\Domain\ValueObject\EventId;
use DateTimeImmutable;
use InvalidArgumentException;
use JsonException;

final class KafkaMessageSerializer
{
    public function serialize(IntegrationEvent $event): string
    {
        return json_encode([
            'eventId' => $event->eventId()->toString(),
            'eventName' => $event->eventName(),
            'aggregateId' => $event->aggregateId(),
            'correlationId' => $event->correlationId(),
            'causationId' => $event->causationId(),
            'occurredAt' => $event->occurredAt()->format(DateTimeImmutable::ATOM),
            'payload' => $event->payload(),
        ], JSON_THROW_ON_ERROR);
    }

    public function deserialize(string $message): IntegrationEvent
    {
        try {
            /** @var array{eventId: string, eventName: string, aggregateId: string, correlationId: string, causationId?: string|null, occurredAt: string, payload: array<string, mixed>} $data */
            $data = json_decode($message, true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new InvalidArgumentException('Kafka message is not valid JSON.', previous: $exception);
        }

        foreach (['eventId', 'eventName', 'aggregateId', 'correlationId', 'occurredAt', 'payload'] as $field) {
            if (!array_key_exists($field, $data)) {
                throw new InvalidArgumentException(sprintf('Kafka message envelope is missing "%s".', $field));
            }
        }

        $eventId = new EventId($data['eventId']);
        $aggregateId = $data['aggregateId'];
        $correlationId = $data['correlationId'];
        $causationId = $data['causationId'] ?? null;
        $occurredAt = new DateTimeImmutable($data['occurredAt']);
        $payload = $data['payload'];

        return match ($data['eventName']) {
            'GardenOfferRequested' => new GardenOfferRequested(
                $eventId,
                $aggregateId,
                $correlationId,
                $causationId,
                $occurredAt,
                (string) $payload['customerEmail'],
                (int) $payload['gardenAreaM2'],
                (string) $payload['sunExposure'],
                (string) $payload['soilType'],
                (string) $payload['style'],
            ),
            'CreateGardenProjectCommand' => new CreateGardenProjectCommand($eventId, $aggregateId, $correlationId, $causationId, $occurredAt),
            'GardenProjectCreated' => new GardenProjectCreated($eventId, $aggregateId, $correlationId, $causationId, $occurredAt, (string) $payload['projectId']),
            'ProposePlantsCommand' => new ProposePlantsCommand($eventId, $aggregateId, $correlationId, $causationId, $occurredAt, (string) $payload['sunExposure']),
            'PlantsProposed' => new PlantsProposed($eventId, $aggregateId, $correlationId, $causationId, $occurredAt, $this->stringList($payload['plants'] ?? [])),
            'CalculatePriceCommand' => new CalculatePriceCommand($eventId, $aggregateId, $correlationId, $causationId, $occurredAt, (int) $payload['gardenAreaM2'], $this->stringList($payload['plants'] ?? [])),
            'PriceCalculated' => new PriceCalculated($eventId, $aggregateId, $correlationId, $causationId, $occurredAt, (int) $payload['priceCents']),
            'GenerateOfferPdfCommand' => new GenerateOfferPdfCommand($eventId, $aggregateId, $correlationId, $causationId, $occurredAt),
            'OfferPdfGenerated' => new OfferPdfGenerated($eventId, $aggregateId, $correlationId, $causationId, $occurredAt, (string) $payload['pdfPath']),
            'SendOfferEmailCommand' => new SendOfferEmailCommand($eventId, $aggregateId, $correlationId, $causationId, $occurredAt),
            'OfferEmailSent' => new OfferEmailSent($eventId, $aggregateId, $correlationId, $causationId, $occurredAt, (string) $payload['emailLogPath']),
            'OfferStepFailed' => new OfferStepFailed(
                $eventId,
                $aggregateId,
                $correlationId,
                $causationId,
                $occurredAt,
                GardenOfferSagaStep::from((string) $payload['failedStep']),
                (string) $payload['reason'],
            ),
            'GardenOfferCompleted' => new GardenOfferCompleted($eventId, $aggregateId, $correlationId, $causationId, $occurredAt),
            default => throw new InvalidArgumentException(sprintf('Unknown Kafka event "%s".', $data['eventName'])),
        };
    }

    /**
     * @param mixed $value
     * @return array<int, string>
     */
    private function stringList(mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }

        return array_values(array_map(static fn (mixed $item): string => (string) $item, $value));
    }
}
