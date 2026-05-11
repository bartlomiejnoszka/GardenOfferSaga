<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Kafka;

use RuntimeException;

final readonly class RdKafkaProducerClient implements KafkaProducerClientInterface
{
    public function __construct(private string $brokers)
    {
    }

    public function produce(string $topic, string $key, string $payload, array $headers = []): void
    {
        if (!class_exists(\RdKafka\Producer::class)) {
            throw new RuntimeException('php-rdkafka extension is required to publish Kafka messages.');
        }

        $config = new \RdKafka\Conf();
        $config->set('bootstrap.servers', $this->brokers);

        $producer = new \RdKafka\Producer($config);

        $producerTopic = $producer->newTopic($topic);
        $producerTopic->producev(
            RD_KAFKA_PARTITION_UA,
            0,
            $payload,
            $key,
            $headers,
        );

        $producer->poll(0);

        for ($flushRetries = 0; $flushRetries < 10; ++$flushRetries) {
            $result = $producer->flush(1000);
            if (RD_KAFKA_RESP_ERR_NO_ERROR === $result) {
                return;
            }
        }

        throw new RuntimeException(sprintf('Unable to flush Kafka producer for topic "%s".', $topic));
    }
}
