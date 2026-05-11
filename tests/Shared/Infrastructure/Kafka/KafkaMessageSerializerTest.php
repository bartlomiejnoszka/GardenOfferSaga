<?php

declare(strict_types=1);

namespace App\Tests\Shared\Infrastructure\Kafka;

use App\GardenOffer\Domain\Event\GardenOfferRequested;
use App\Shared\Domain\ValueObject\EventId;
use App\Shared\Infrastructure\Kafka\KafkaMessageSerializer;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class KafkaMessageSerializerTest extends TestCase
{
    public function testItSerializesEventEnvelope(): void
    {
        $serializer = new KafkaMessageSerializer();
        $event = new GardenOfferRequested(
            new EventId('018f5774-2b40-7d5e-b5cc-9f16f2a7c001'),
            '018f5774-2b40-7d5e-b5cc-9f16f2a7c002',
            '018f5774-2b40-7d5e-b5cc-9f16f2a7c002',
            null,
            new DateTimeImmutable('2026-05-11T10:00:00+02:00'),
            'client@example.com',
            25,
            'partial_shade',
            'sandy',
            'naturalistic',
        );

        $encoded = $serializer->serialize($event);
        $decoded = json_decode($encoded, true, flags: JSON_THROW_ON_ERROR);

        self::assertSame('018f5774-2b40-7d5e-b5cc-9f16f2a7c001', $decoded['eventId']);
        self::assertSame('GardenOfferRequested', $decoded['eventName']);
        self::assertSame('018f5774-2b40-7d5e-b5cc-9f16f2a7c002', $decoded['aggregateId']);
        self::assertSame('018f5774-2b40-7d5e-b5cc-9f16f2a7c002', $decoded['correlationId']);
        self::assertNull($decoded['causationId']);
        self::assertSame('2026-05-11T10:00:00+02:00', $decoded['occurredAt']);
        self::assertSame('client@example.com', $decoded['payload']['customerEmail']);
    }
}
