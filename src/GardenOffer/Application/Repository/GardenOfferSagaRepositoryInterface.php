<?php

declare(strict_types=1);

namespace App\GardenOffer\Application\Repository;

use App\GardenOffer\Domain\Entity\GardenOfferSaga;

interface GardenOfferSagaRepositoryInterface
{
    public function save(GardenOfferSaga $saga): void;

    public function getByOfferId(string $offerId): GardenOfferSaga;
}
