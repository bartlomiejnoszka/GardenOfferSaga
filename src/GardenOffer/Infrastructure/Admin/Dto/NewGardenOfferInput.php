<?php

declare(strict_types=1);

namespace App\GardenOffer\Infrastructure\Admin\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final class NewGardenOfferInput
{
    #[Assert\NotBlank]
    #[Assert\Email]
    public string $customerEmail = '';

    #[Assert\NotBlank]
    #[Assert\Positive]
    public int $gardenAreaM2 = 25;

    #[Assert\NotBlank]
    public string $sunExposure = 'partial_shade';

    #[Assert\NotBlank]
    public string $soilType = 'sandy';

    #[Assert\NotBlank]
    public string $style = 'naturalistic';
}
