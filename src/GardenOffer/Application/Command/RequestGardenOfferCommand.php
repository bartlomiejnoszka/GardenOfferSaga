<?php

declare(strict_types=1);

namespace App\GardenOffer\Application\Command;

final readonly class RequestGardenOfferCommand
{
    public function __construct(
        public string $customerEmail,
        public int $gardenAreaM2,
        public string $sunExposure,
        public string $soilType,
        public string $style,
    ) {
    }
}
