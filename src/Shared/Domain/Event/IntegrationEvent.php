<?php

declare(strict_types=1);

namespace App\Shared\Domain\Event;

use App\Shared\Domain\ValueObject\EventId;
use DateTimeImmutable;

interface IntegrationEvent
{
    public function eventId(): EventId;

    public function eventName(): string;

    public function aggregateId(): string;

    public function correlationId(): string;

    public function causationId(): ?string;

    public function occurredAt(): DateTimeImmutable;

    /**
     * @return array<string, mixed>
     */
    public function payload(): array;

    public function topic(): string;
}
