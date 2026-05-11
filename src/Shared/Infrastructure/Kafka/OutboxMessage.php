<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Kafka;

use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'outbox_message')]
#[ORM\Index(columns: ['status', 'created_at'], name: 'idx_outbox_message_status_created')]
class OutboxMessage
{
    #[ORM\Id]
    #[ORM\Column(type: Types::GUID)]
    private string $id;

    #[ORM\Column(length: 100, unique: true)]
    private string $eventId;

    #[ORM\Column(length: 255)]
    private string $topic;

    #[ORM\Column(name: 'message_key', length: 100)]
    private string $key;

    #[ORM\Column(type: Types::TEXT)]
    private string $payload;

    /**
     * @var array<string, string>
     */
    #[ORM\Column(type: Types::JSON)]
    private array $headers;

    #[ORM\Column(length: 30)]
    private string $status = 'pending';

    #[ORM\Column(type: Types::INTEGER)]
    private int $attempts = 0;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $lastError = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private DateTimeImmutable $createdAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?DateTimeImmutable $publishedAt = null;

    /**
     * @param array<string, string> $headers
     */
    public function __construct(string $id, string $eventId, string $topic, string $key, string $payload, array $headers)
    {
        $this->id = $id;
        $this->eventId = $eventId;
        $this->topic = $topic;
        $this->key = $key;
        $this->payload = $payload;
        $this->headers = $headers;
        $this->createdAt = new DateTimeImmutable();
    }

    public function id(): string
    {
        return $this->id;
    }

    public function eventId(): string
    {
        return $this->eventId;
    }

    public function topic(): string
    {
        return $this->topic;
    }

    public function key(): string
    {
        return $this->key;
    }

    public function payload(): string
    {
        return $this->payload;
    }

    /**
     * @return array<string, string>
     */
    public function headers(): array
    {
        return $this->headers;
    }

    public function attempts(): int
    {
        return $this->attempts;
    }

    public function markPublished(): void
    {
        $this->status = 'published';
        $this->publishedAt = new DateTimeImmutable();
        $this->lastError = null;
    }

    public function markFailed(string $error, int $maxAttempts): void
    {
        ++$this->attempts;
        $this->lastError = $error;
        $this->status = $this->attempts >= $maxAttempts ? 'dead_lettered' : 'pending';
    }
}
