<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Kafka;

interface KafkaProducerClientInterface
{
    /**
     * @param array<string, string> $headers
     */
    public function produce(string $topic, string $key, string $payload, array $headers = []): void;
}
