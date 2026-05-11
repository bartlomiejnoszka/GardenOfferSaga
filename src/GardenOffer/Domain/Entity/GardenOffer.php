<?php

declare(strict_types=1);

namespace App\GardenOffer\Domain\Entity;

use App\GardenOffer\Domain\Enum\GardenOfferStatus;
use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'garden_offer')]
class GardenOffer
{
    #[ORM\Id]
    #[ORM\Column(type: Types::GUID)]
    private string $id;

    #[ORM\Column(length: 255)]
    private string $customerEmail;

    #[ORM\Column(type: Types::INTEGER)]
    private int $gardenAreaM2;

    #[ORM\Column(length: 50)]
    private string $sunExposure;

    #[ORM\Column(length: 50)]
    private string $soilType;

    #[ORM\Column(length: 80)]
    private string $style;

    #[ORM\Column(enumType: GardenOfferStatus::class)]
    private GardenOfferStatus $status;

    /**
     * @var array<int, string>|null
     */
    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $plantProposal = null;

    #[ORM\Column(type: Types::INTEGER, nullable: true)]
    private ?int $calculatedPriceCents = null;

    #[ORM\Column(length: 500, nullable: true)]
    private ?string $pdfPath = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $failureReason = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private DateTimeImmutable $createdAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private DateTimeImmutable $updatedAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?DateTimeImmutable $completedAt = null;

    public function __construct(
        string $id,
        string $customerEmail,
        int $gardenAreaM2,
        string $sunExposure,
        string $soilType,
        string $style,
    ) {
        $now = new DateTimeImmutable();

        $this->id = $id;
        $this->customerEmail = $customerEmail;
        $this->gardenAreaM2 = $gardenAreaM2;
        $this->sunExposure = $sunExposure;
        $this->soilType = $soilType;
        $this->style = $style;
        $this->status = GardenOfferStatus::Requested;
        $this->createdAt = $now;
        $this->updatedAt = $now;
    }

    public function id(): string
    {
        return $this->id;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function customerEmail(): string
    {
        return $this->customerEmail;
    }

    public function getCustomerEmail(): string
    {
        return $this->customerEmail;
    }

    public function gardenAreaM2(): int
    {
        return $this->gardenAreaM2;
    }

    public function getGardenAreaM2(): int
    {
        return $this->gardenAreaM2;
    }

    public function sunExposure(): string
    {
        return $this->sunExposure;
    }

    public function getSunExposure(): string
    {
        return $this->sunExposure;
    }

    public function soilType(): string
    {
        return $this->soilType;
    }

    public function getSoilType(): string
    {
        return $this->soilType;
    }

    public function style(): string
    {
        return $this->style;
    }

    public function getStyle(): string
    {
        return $this->style;
    }

    public function status(): GardenOfferStatus
    {
        return $this->status;
    }

    public function getStatus(): string
    {
        return $this->status->value;
    }

    /**
     * @return array<int, string>|null
     */
    public function plantProposal(): ?array
    {
        return $this->plantProposal;
    }

    /**
     * @return array<int, string>|null
     */
    public function getPlantProposal(): ?array
    {
        return $this->plantProposal;
    }

    public function calculatedPriceCents(): ?int
    {
        return $this->calculatedPriceCents;
    }

    public function getCalculatedPriceCents(): ?int
    {
        return $this->calculatedPriceCents;
    }

    public function pdfPath(): ?string
    {
        return $this->pdfPath;
    }

    public function getPdfPath(): ?string
    {
        return $this->pdfPath;
    }

    public function failureReason(): ?string
    {
        return $this->failureReason;
    }

    public function getFailureReason(): ?string
    {
        return $this->failureReason;
    }

    public function createdAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function updatedAt(): DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function getUpdatedAt(): DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function completedAt(): ?DateTimeImmutable
    {
        return $this->completedAt;
    }

    public function getCompletedAt(): ?DateTimeImmutable
    {
        return $this->completedAt;
    }

    public function markProjectCreated(): void
    {
        $this->transitionTo(GardenOfferStatus::ProjectCreated);
    }

    /**
     * @param array<int, string> $plants
     */
    public function recordPlantProposal(array $plants): void
    {
        $this->plantProposal = $plants;
        $this->transitionTo(GardenOfferStatus::PlantsProposed);
    }

    public function recordCalculatedPrice(int $priceCents): void
    {
        $this->calculatedPriceCents = $priceCents;
        $this->transitionTo(GardenOfferStatus::PriceCalculated);
    }

    public function recordPdfGenerated(string $pdfPath): void
    {
        $this->pdfPath = $pdfPath;
        $this->transitionTo(GardenOfferStatus::PdfGenerated);
    }

    public function recordEmailSent(): void
    {
        $this->transitionTo(GardenOfferStatus::EmailSent);
    }

    public function complete(): void
    {
        $this->status = GardenOfferStatus::Completed;
        $this->completedAt = new DateTimeImmutable();
        $this->touch();
    }

    public function markReadyButNotSent(string $reason): void
    {
        $this->status = GardenOfferStatus::ReadyButNotSent;
        $this->failureReason = $reason;
        $this->touch();
    }

    public function fail(string $reason): void
    {
        $this->status = GardenOfferStatus::Failed;
        $this->failureReason = $reason;
        $this->touch();
    }

    private function transitionTo(GardenOfferStatus $status): void
    {
        $this->status = $status;
        $this->touch();
    }

    private function touch(): void
    {
        $this->updatedAt = new DateTimeImmutable();
    }
}
