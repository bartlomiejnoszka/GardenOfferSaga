<?php

declare(strict_types=1);

namespace App\GardenOffer\Application\Repository;

use App\GardenOffer\Domain\Entity\GardenOffer;

interface GardenOfferRepositoryInterface
{
    public function save(GardenOffer $offer): void;

    public function get(string $id): GardenOffer;
}
