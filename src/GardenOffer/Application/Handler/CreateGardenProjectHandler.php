<?php

declare(strict_types=1);

namespace App\GardenOffer\Application\Handler;

use App\GardenOffer\Application\Command\CreateGardenProjectCommand;
use App\GardenOffer\Application\Repository\GardenOfferRepositoryInterface;
use App\GardenOffer\Domain\Event\GardenProjectCreated;
use App\Shared\Application\EventBus\EventPublisherInterface;
use App\Shared\Domain\ValueObject\EventId;
use DateTimeImmutable;

final readonly class CreateGardenProjectHandler
{
    public function __construct(
        private GardenOfferRepositoryInterface $offers,
        private EventPublisherInterface $publisher,
    ) {
    }

    public function __invoke(CreateGardenProjectCommand $command): void
    {
        $offer = $this->offers->get($command->aggregateId());
        $offer->markProjectCreated();
        $this->offers->save($offer);

        $this->publisher->publish(new GardenProjectCreated(
            eventId: EventId::generate(),
            aggregateId: $command->aggregateId(),
            correlationId: $command->correlationId(),
            causationId: $command->eventId()->toString(),
            occurredAt: new DateTimeImmutable(),
            projectId: 'project-'.$command->aggregateId(),
        ));
    }
}
