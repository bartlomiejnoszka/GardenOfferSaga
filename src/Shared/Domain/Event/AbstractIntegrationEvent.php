<?php

declare(strict_types=1);

namespace App\Shared\Domain\Event;

use App\Shared\Domain\ValueObject\EventId;
use DateTimeImmutable;

abstract readonly class AbstractIntegrationEvent implements IntegrationEvent
{
    public function __construct(
        private EventId $eventId,
        private string $aggregateId,
        private string $correlationId,
        private ?string $causationId,
        private DateTimeImmutable $occurredAt,
    ) {
    }

    public function eventId(): EventId
    {
        return $this->eventId;
    }

    public function eventName(): string
    {
        $parts = explode('\\', static::class);

        return (string) end($parts);
    }

    public function aggregateId(): string
    {
        return $this->aggregateId;
    }

    public function correlationId(): string
    {
        return $this->correlationId;
    }

    public function causationId(): ?string
    {
        return $this->causationId;
    }

    public function occurredAt(): DateTimeImmutable
    {
        return $this->occurredAt;
    }
}
