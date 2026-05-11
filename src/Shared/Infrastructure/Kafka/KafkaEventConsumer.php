<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Kafka;

use App\Shared\Domain\Event\IntegrationEvent;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Throwable;

final readonly class KafkaEventConsumer
{
    public function __construct(
        private string $brokers,
        private KafkaMessageSerializer $serializer,
        private ProcessedKafkaMessageRepository $processedMessages,
        private DeadLetterPublisher $deadLetters,
        private LoggerInterface $logger,
    ) {
    }

    /**
     * @param array<int, string> $topics
     * @param callable(IntegrationEvent): void $handler
     */
    public function consume(array $topics, string $groupId, callable $handler): void
    {
        if (!class_exists(\RdKafka\KafkaConsumer::class)) {
            throw new RuntimeException('php-rdkafka extension is required to consume Kafka messages.');
        }

        $conf = new \RdKafka\Conf();
        $conf->set('metadata.broker.list', $this->brokers);
        $conf->set('group.id', $groupId);
        $conf->set('auto.offset.reset', 'earliest');
        $conf->set('enable.auto.commit', 'false');

        $consumer = new \RdKafka\KafkaConsumer($conf);
        $consumer->subscribe($topics);

        $this->logger->info('Kafka consumer started', [
            'groupId' => $groupId,
            'topics' => $topics,
        ]);

        while (true) {
            $message = $consumer->consume(1000);

            switch ($message->err) {
                case RD_KAFKA_RESP_ERR_NO_ERROR:
                    $event = $this->serializer->deserialize((string) $message->payload);
                    $eventId = $event->eventId()->toString();

                    $this->logger->info('Consumed Kafka event', [
                        'topic' => $message->topic_name,
                        'partition' => $message->partition,
                        'offset' => $message->offset,
                        'key' => $message->key,
                        'groupId' => $groupId,
                        'eventName' => $event->eventName(),
                        'eventId' => $eventId,
                    ]);

                    if ($this->processedMessages->hasProcessed($eventId, $groupId)) {
                        $this->logger->info('Skipping already processed Kafka event', [
                            'eventId' => $eventId,
                            'groupId' => $groupId,
                        ]);
                        $consumer->commit($message);
                        break;
                    }

                    try {
                        $handler($event);
                        $this->processedMessages->markProcessed($eventId, $groupId);
                    } catch (Throwable $throwable) {
                        $this->deadLetters->publish(
                            key: (string) $message->key,
                            originalPayload: (string) $message->payload,
                            error: $throwable->getMessage(),
                            context: [
                                'topic' => $message->topic_name,
                                'partition' => $message->partition,
                                'offset' => $message->offset,
                                'groupId' => $groupId,
                                'eventId' => $eventId,
                                'eventName' => $event->eventName(),
                            ],
                        );
                    }

                    $consumer->commit($message);
                    break;

                case RD_KAFKA_RESP_ERR__PARTITION_EOF:
                case RD_KAFKA_RESP_ERR__TIMED_OUT:
                    break;

                default:
                    throw new RuntimeException($message->errstr(), $message->err);
            }
        }
    }
}
