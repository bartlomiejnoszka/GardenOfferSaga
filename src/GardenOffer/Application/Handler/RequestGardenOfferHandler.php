<?php

declare(strict_types=1);

namespace App\GardenOffer\Application\Handler;

use App\GardenOffer\Application\Command\RequestGardenOfferCommand;
use App\GardenOffer\Application\Repository\GardenOfferRepositoryInterface;
use App\GardenOffer\Application\Repository\GardenOfferSagaRepositoryInterface;
use App\GardenOffer\Domain\Entity\GardenOffer;
use App\GardenOffer\Domain\Entity\GardenOfferSaga;
use App\GardenOffer\Domain\Event\GardenOfferRequested;
use App\Shared\Application\EventBus\EventPublisherInterface;
use App\Shared\Domain\ValueObject\EventId;
use DateTimeImmutable;
use Symfony\Component\Uid\Uuid;

final readonly class RequestGardenOfferHandler
{
    public function __construct(
        private GardenOfferRepositoryInterface $offers,
        private GardenOfferSagaRepositoryInterface $sagas,
        private EventPublisherInterface $publisher,
    ) {
    }

    public function __invoke(RequestGardenOfferCommand $command): string
    {
        $offerId = Uuid::v7()->toRfc4122();
        $offer = new GardenOffer(
            id: $offerId,
            customerEmail: $command->customerEmail,
            gardenAreaM2: $command->gardenAreaM2,
            sunExposure: $command->sunExposure,
            soilType: $command->soilType,
            style: $command->style,
        );
        $saga = new GardenOfferSaga(Uuid::v7()->toRfc4122(), $offerId, $offerId);

        $this->offers->save($offer);
        $this->sagas->save($saga);

        $this->publisher->publish(new GardenOfferRequested(
            eventId: EventId::generate(),
            aggregateId: $offerId,
            correlationId: $offerId,
            causationId: null,
            occurredAt: new DateTimeImmutable(),
            customerEmail: $command->customerEmail,
            gardenAreaM2: $command->gardenAreaM2,
            sunExposure: $command->sunExposure,
            soilType: $command->soilType,
            style: $command->style,
        ));

        return $offerId;
    }
}
