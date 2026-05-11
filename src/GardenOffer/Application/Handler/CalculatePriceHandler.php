<?php

declare(strict_types=1);

namespace App\GardenOffer\Application\Handler;

use App\GardenOffer\Application\Command\CalculatePriceCommand;
use App\GardenOffer\Application\Repository\GardenOfferRepositoryInterface;
use App\GardenOffer\Domain\Event\PriceCalculated;
use App\Shared\Application\EventBus\EventPublisherInterface;
use App\Shared\Domain\ValueObject\EventId;
use DateTimeImmutable;

final readonly class CalculatePriceHandler
{
    public function __construct(
        private GardenOfferRepositoryInterface $offers,
        private EventPublisherInterface $publisher,
    ) {
    }

    public function __invoke(CalculatePriceCommand $command): void
    {
        $priceCents = ($command->gardenAreaM2 * 12000) + (count($command->plants) * 3500);

        $offer = $this->offers->get($command->aggregateId());
        $offer->recordCalculatedPrice($priceCents);
        $this->offers->save($offer);

        $this->publisher->publish(new PriceCalculated(
            eventId: EventId::generate(),
            aggregateId: $command->aggregateId(),
            correlationId: $command->correlationId(),
            causationId: $command->eventId()->toString(),
            occurredAt: new DateTimeImmutable(),
            priceCents: $priceCents,
        ));
    }
}
