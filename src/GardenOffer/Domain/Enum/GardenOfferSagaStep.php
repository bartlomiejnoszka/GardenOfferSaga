<?php

declare(strict_types=1);

namespace App\GardenOffer\Domain\Enum;

enum GardenOfferSagaStep: string
{
    case Requested = 'requested';
    case ProjectCreation = 'project_creation';
    case PlantProposal = 'plant_proposal';
    case Pricing = 'pricing';
    case PdfGeneration = 'pdf_generation';
    case EmailSending = 'email_sending';
    case Completed = 'completed';
    case Failed = 'failed';
}
