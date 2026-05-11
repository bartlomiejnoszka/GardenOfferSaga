<?php

declare(strict_types=1);

namespace App\GardenOffer\Domain\Enum;

enum GardenOfferStatus: string
{
    case Requested = 'requested';
    case ProjectCreated = 'project_created';
    case PlantsProposed = 'plants_proposed';
    case PriceCalculated = 'price_calculated';
    case PdfGenerated = 'pdf_generated';
    case EmailSent = 'email_sent';
    case Completed = 'completed';
    case ReadyButNotSent = 'ready_but_not_sent';
    case Failed = 'failed';
}
