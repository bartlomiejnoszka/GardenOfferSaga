<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Kafka;

use App\Shared\Application\EventBus\EventPublisherInterface;
use App\Shared\Domain\Event\IntegrationEvent;
use Psr\Log\LoggerInterface;

final readonly class KafkaEventPublisher implements EventPublisherInterface
{
    public function __construct(
        private KafkaProducerClientInterface $producer,
        private KafkaMessageSerializer $serializer,
        private LoggerInterface $logger,
    ) {
    }

    public function publish(IntegrationEvent $event): void
    {
        $key = $event->aggregateId();
        $payload = $this->serializer->serialize($event);

        $this->producer->produce(
            topic: $event->topic(),
            key: $key,
            payload: $payload,
            headers: [
                'eventName' => $event->eventName(),
                'correlationId' => $event->correlationId(),
            ],
        );

        $this->logger->info('Produced Kafka event', [
            'topic' => $event->topic(),
            'key' => $key,
            'eventName' => $event->eventName(),
            'eventId' => $event->eventId()->toString(),
            'correlationId' => $event->correlationId(),
        ]);
    }
}
