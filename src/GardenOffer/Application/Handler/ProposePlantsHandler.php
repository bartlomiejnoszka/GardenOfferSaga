<?php

declare(strict_types=1);

namespace App\GardenOffer\Application\Handler;

use App\GardenOffer\Application\Command\ProposePlantsCommand;
use App\GardenOffer\Application\Repository\GardenOfferRepositoryInterface;
use App\GardenOffer\Domain\Event\PlantsProposed;
use App\Shared\Application\EventBus\EventPublisherInterface;
use App\Shared\Domain\ValueObject\EventId;
use DateTimeImmutable;

final readonly class ProposePlantsHandler
{
    public function __construct(
        private GardenOfferRepositoryInterface $offers,
        private EventPublisherInterface $publisher,
    ) {
    }

    public function __invoke(ProposePlantsCommand $command): void
    {
        $plants = match ($command->sunExposure) {
            'full_sun' => ['lavender', 'salvia', 'ornamental grass'],
            'shade' => ['hosta', 'fern', 'heuchera'],
            default => ['hydrangea', 'hosta', 'fern'],
        };

        $offer = $this->offers->get($command->aggregateId());
        $offer->recordPlantProposal($plants);
        $this->offers->save($offer);

        $this->publisher->publish(new PlantsProposed(
            eventId: EventId::generate(),
            aggregateId: $command->aggregateId(),
            correlationId: $command->correlationId(),
            causationId: $command->eventId()->toString(),
            occurredAt: new DateTimeImmutable(),
            plants: $plants,
        ));
    }
}
