<?php

declare(strict_types=1);

namespace App\Tests\Shared\Infrastructure\Kafka;

use App\GardenOffer\Domain\Event\GardenOfferRequested;
use App\Shared\Domain\ValueObject\EventId;
use App\Shared\Infrastructure\Kafka\KafkaEventPublisher;
use App\Shared\Infrastructure\Kafka\KafkaMessageSerializer;
use App\Shared\Infrastructure\Kafka\KafkaProducerClientInterface;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

final class KafkaEventPublisherTest extends TestCase
{
    public function testItUsesOfferIdAsKafkaMessageKey(): void
    {
        $producer = new RecordingProducer();
        $publisher = new KafkaEventPublisher($producer, new KafkaMessageSerializer(), new NullLogger());
        $offerId = '018f5774-2b40-7d5e-b5cc-9f16f2a7c101';

        $publisher->publish(new GardenOfferRequested(
            new EventId('018f5774-2b40-7d5e-b5cc-9f16f2a7c100'),
            $offerId,
            $offerId,
            null,
            new DateTimeImmutable('2026-05-11T10:00:00+02:00'),
            'client@example.com',
            25,
            'partial_shade',
            'sandy',
            'naturalistic',
        ));

        self::assertSame($offerId, $producer->key);
        self::assertSame('garden.offer.requested', $producer->topic);
    }
}

final class RecordingProducer implements KafkaProducerClientInterface
{
    public ?string $topic = null;
    public ?string $key = null;

    public function produce(string $topic, string $key, string $payload, array $headers = []): void
    {
        $this->topic = $topic;
        $this->key = $key;
    }
}
