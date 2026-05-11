<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Kafka;

final class KafkaTopic
{
    public const string GARDEN_OFFER_REQUESTED = 'garden.offer.requested';
    public const string GARDEN_PROJECT_CREATE_REQUESTED = 'garden.project.create_requested';
    public const string GARDEN_PROJECT_CREATED = 'garden.project.created';
    public const string GARDEN_PLANTS_PROPOSE_REQUESTED = 'garden.plants.propose_requested';
    public const string GARDEN_PLANTS_PROPOSED = 'garden.plants.proposed';
    public const string GARDEN_PRICE_CALCULATE_REQUESTED = 'garden.price.calculate_requested';
    public const string GARDEN_PRICE_CALCULATED = 'garden.price.calculated';
    public const string GARDEN_OFFER_PDF_GENERATE_REQUESTED = 'garden.offer_pdf.generate_requested';
    public const string GARDEN_OFFER_PDF_GENERATED = 'garden.offer_pdf.generated';
    public const string GARDEN_EMAIL_SEND_REQUESTED = 'garden.email.send_requested';
    public const string GARDEN_EMAIL_SENT = 'garden.email.sent';
    public const string GARDEN_OFFER_COMPLETED = 'garden.offer.completed';
    public const string GARDEN_OFFER_FAILED = 'garden.offer.failed';
    public const string GARDEN_DEAD_LETTER = 'garden.dead_letter';
}
