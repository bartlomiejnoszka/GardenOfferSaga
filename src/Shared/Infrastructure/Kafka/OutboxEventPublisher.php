<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Kafka;

use App\Shared\Application\EventBus\EventPublisherInterface;
use App\Shared\Domain\Event\IntegrationEvent;
use Psr\Log\LoggerInterface;
use Symfony\Component\Uid\Uuid;

final readonly class OutboxEventPublisher implements EventPublisherInterface
{
    public function __construct(
        private OutboxMessageRepository $outbox,
        private KafkaMessageSerializer $serializer,
        private LoggerInterface $logger,
    ) {
    }

    public function publish(IntegrationEvent $event): void
    {
        $message = new OutboxMessage(
            id: Uuid::v7()->toRfc4122(),
            eventId: $event->eventId()->toString(),
            topic: $event->topic(),
            key: $event->aggregateId(),
            payload: $this->serializer->serialize($event),
            headers: [
                'eventName' => $event->eventName(),
                'correlationId' => $event->correlationId(),
            ],
        );

        $this->outbox->save($message);

        $this->logger->info('Queued event in outbox', [
            'topic' => $event->topic(),
            'key' => $event->aggregateId(),
            'eventName' => $event->eventName(),
            'eventId' => $event->eventId()->toString(),
        ]);
    }
}
