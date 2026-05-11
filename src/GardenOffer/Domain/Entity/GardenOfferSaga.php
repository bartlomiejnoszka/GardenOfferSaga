<?php

declare(strict_types=1);

namespace App\GardenOffer\Domain\Entity;

use App\GardenOffer\Domain\Enum\GardenOfferSagaStep;
use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'garden_offer_saga')]
#[ORM\Index(columns: ['offer_id'], name: 'idx_garden_offer_saga_offer_id')]
class GardenOfferSaga
{
    #[ORM\Id]
    #[ORM\Column(type: Types::GUID)]
    private string $id;

    #[ORM\Column(type: Types::GUID)]
    private string $offerId;

    #[ORM\Column(length: 50)]
    private string $status;

    #[ORM\Column(length: 80)]
    private string $currentStep;

    #[ORM\Column(length: 100)]
    private string $correlationId;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $lastEventId = null;

    #[ORM\Column(type: Types::INTEGER)]
    private int $retryCount = 0;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $failureReason = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private DateTimeImmutable $createdAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private DateTimeImmutable $updatedAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?DateTimeImmutable $completedAt = null;

    public function __construct(string $id, string $offerId, string $correlationId)
    {
        $now = new DateTimeImmutable();

        $this->id = $id;
        $this->offerId = $offerId;
        $this->status = 'running';
        $this->currentStep = GardenOfferSagaStep::Requested->value;
        $this->correlationId = $correlationId;
        $this->createdAt = $now;
        $this->updatedAt = $now;
    }

    public function id(): string
    {
        return $this->id;
    }

    public function offerId(): string
    {
        return $this->offerId;
    }

    public function status(): string
    {
        return $this->status;
    }

    public function currentStep(): string
    {
        return $this->currentStep;
    }

    public function correlationId(): string
    {
        return $this->correlationId;
    }

    public function retryCount(): int
    {
        return $this->retryCount;
    }

    public function failureReason(): ?string
    {
        return $this->failureReason;
    }

    public function moveTo(GardenOfferSagaStep $step, string $eventId): void
    {
        $this->currentStep = $step->value;
        $this->lastEventId = $eventId;
        $this->touch();
    }

    public function recordRetry(string $reason, string $eventId): int
    {
        ++$this->retryCount;
        $this->failureReason = $reason;
        $this->lastEventId = $eventId;
        $this->touch();

        return $this->retryCount;
    }

    public function complete(string $eventId): void
    {
        $this->status = 'completed';
        $this->currentStep = GardenOfferSagaStep::Completed->value;
        $this->lastEventId = $eventId;
        $this->completedAt = new DateTimeImmutable();
        $this->touch();
    }

    public function fail(string $reason, string $eventId): void
    {
        $this->status = 'failed';
        $this->currentStep = GardenOfferSagaStep::Failed->value;
        $this->failureReason = $reason;
        $this->lastEventId = $eventId;
        $this->completedAt = new DateTimeImmutable();
        $this->touch();
    }

    public function finishReadyButNotSent(string $reason, string $eventId): void
    {
        $this->status = 'ready_but_not_sent';
        $this->currentStep = GardenOfferSagaStep::EmailSending->value;
        $this->failureReason = $reason;
        $this->lastEventId = $eventId;
        $this->completedAt = new DateTimeImmutable();
        $this->touch();
    }

    private function touch(): void
    {
        $this->updatedAt = new DateTimeImmutable();
    }
}
