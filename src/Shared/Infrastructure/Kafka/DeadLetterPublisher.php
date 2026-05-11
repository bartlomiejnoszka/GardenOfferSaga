<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Kafka;

use JsonException;
use Psr\Log\LoggerInterface;

final readonly class DeadLetterPublisher
{
    public function __construct(
        private KafkaProducerClientInterface $producer,
        private LoggerInterface $logger,
    ) {
    }

    /**
     * @param array<string, mixed> $context
     */
    public function publish(string $key, string $originalPayload, string $error, array $context = []): void
    {
        try {
            $payload = json_encode([
                'error' => $error,
                'context' => $context,
                'originalPayload' => json_decode($originalPayload, true, flags: JSON_THROW_ON_ERROR),
            ], JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            $payload = json_encode([
                'error' => $error,
                'context' => $context,
                'originalPayload' => $originalPayload,
            ], JSON_THROW_ON_ERROR);
        }

        $this->producer->produce(KafkaTopic::GARDEN_DEAD_LETTER, $key, $payload, [
            'error' => substr($error, 0, 250),
        ]);

        $this->logger->error('Published Kafka dead-letter message', $context + ['key' => $key]);
    }
}
