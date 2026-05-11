<?php

declare(strict_types=1);

namespace App\GardenOffer\Application\Saga;

use App\GardenOffer\Application\Command\CalculatePriceCommand;
use App\GardenOffer\Application\Command\CreateGardenProjectCommand;
use App\GardenOffer\Application\Command\GenerateOfferPdfCommand;
use App\GardenOffer\Application\Command\ProposePlantsCommand;
use App\GardenOffer\Application\Command\SendOfferEmailCommand;
use App\GardenOffer\Application\Repository\GardenOfferRepositoryInterface;
use App\GardenOffer\Application\Repository\GardenOfferSagaRepositoryInterface;
use App\GardenOffer\Domain\Enum\GardenOfferSagaStep;
use App\GardenOffer\Domain\Event\GardenOfferCompleted;
use App\GardenOffer\Domain\Event\GardenOfferRequested;
use App\GardenOffer\Domain\Event\GardenProjectCreated;
use App\GardenOffer\Domain\Event\OfferEmailSent;
use App\GardenOffer\Domain\Event\OfferPdfGenerated;
use App\GardenOffer\Domain\Event\OfferStepFailed;
use App\GardenOffer\Domain\Event\PlantsProposed;
use App\GardenOffer\Domain\Event\PriceCalculated;
use App\Shared\Application\EventBus\EventPublisherInterface;
use App\Shared\Domain\Event\IntegrationEvent;
use App\Shared\Domain\ValueObject\EventId;
use DateTimeImmutable;
use Psr\Log\LoggerInterface;

final readonly class GardenOfferSagaProcessManager
{
    private const RETRY_MAX = 3;

    public function __construct(
        private GardenOfferRepositoryInterface $offers,
        private GardenOfferSagaRepositoryInterface $sagas,
        private EventPublisherInterface $publisher,
        private LoggerInterface $logger,
    ) {
    }

    public function handle(IntegrationEvent $event): void
    {
        match (true) {
            $event instanceof GardenOfferRequested => $this->onGardenOfferRequested($event),
            $event instanceof GardenProjectCreated => $this->onGardenProjectCreated($event),
            $event instanceof PlantsProposed => $this->onPlantsProposed($event),
            $event instanceof PriceCalculated => $this->onPriceCalculated($event),
            $event instanceof OfferPdfGenerated => $this->onOfferPdfGenerated($event),
            $event instanceof OfferEmailSent => $this->onOfferEmailSent($event),
            $event instanceof OfferStepFailed => $this->onOfferStepFailed($event),
            default => $this->logger->warning('Saga ignored unsupported event', ['eventName' => $event->eventName()]),
        };
    }

    private function onGardenOfferRequested(GardenOfferRequested $event): void
    {
        $saga = $this->sagas->getByOfferId($event->aggregateId());
        $saga->moveTo(GardenOfferSagaStep::ProjectCreation, $event->eventId()->toString());
        $this->sagas->save($saga);

        $this->publisher->publish(new CreateGardenProjectCommand(
            EventId::generate(),
            $event->aggregateId(),
            $event->correlationId(),
            $event->eventId()->toString(),
            new DateTimeImmutable(),
        ));
    }

    private function onGardenProjectCreated(GardenProjectCreated $event): void
    {
        $offer = $this->offers->get($event->aggregateId());
        $saga = $this->sagas->getByOfferId($event->aggregateId());
        $saga->moveTo(GardenOfferSagaStep::PlantProposal, $event->eventId()->toString());
        $this->sagas->save($saga);

        $this->publisher->publish(new ProposePlantsCommand(
            EventId::generate(),
            $event->aggregateId(),
            $event->correlationId(),
            $event->eventId()->toString(),
            new DateTimeImmutable(),
            $offer->sunExposure(),
        ));
    }

    private function onPlantsProposed(PlantsProposed $event): void
    {
        $offer = $this->offers->get($event->aggregateId());
        $saga = $this->sagas->getByOfferId($event->aggregateId());
        $saga->moveTo(GardenOfferSagaStep::Pricing, $event->eventId()->toString());
        $this->sagas->save($saga);

        $this->publisher->publish(new CalculatePriceCommand(
            EventId::generate(),
            $event->aggregateId(),
            $event->correlationId(),
            $event->eventId()->toString(),
            new DateTimeImmutable(),
            $offer->gardenAreaM2(),
            $event->plants,
        ));
    }

    private function onPriceCalculated(PriceCalculated $event): void
    {
        $saga = $this->sagas->getByOfferId($event->aggregateId());
        $saga->moveTo(GardenOfferSagaStep::PdfGeneration, $event->eventId()->toString());
        $this->sagas->save($saga);

        $this->publisher->publish(new GenerateOfferPdfCommand(
            EventId::generate(),
            $event->aggregateId(),
            $event->correlationId(),
            $event->eventId()->toString(),
            new DateTimeImmutable(),
        ));
    }

    private function onOfferPdfGenerated(OfferPdfGenerated $event): void
    {
        $saga = $this->sagas->getByOfferId($event->aggregateId());
        $saga->moveTo(GardenOfferSagaStep::EmailSending, $event->eventId()->toString());
        $this->sagas->save($saga);

        $this->publisher->publish(new SendOfferEmailCommand(
            EventId::generate(),
            $event->aggregateId(),
            $event->correlationId(),
            $event->eventId()->toString(),
            new DateTimeImmutable(),
        ));
    }

    private function onOfferEmailSent(OfferEmailSent $event): void
    {
        $offer = $this->offers->get($event->aggregateId());
        $offer->complete();
        $this->offers->save($offer);

        $saga = $this->sagas->getByOfferId($event->aggregateId());
        $saga->complete($event->eventId()->toString());
        $this->sagas->save($saga);

        $this->publisher->publish(new GardenOfferCompleted(
            EventId::generate(),
            $event->aggregateId(),
            $event->correlationId(),
            $event->eventId()->toString(),
            new DateTimeImmutable(),
        ));
    }

    private function onOfferStepFailed(OfferStepFailed $event): void
    {
        $offer = $this->offers->get($event->aggregateId());
        $saga = $this->sagas->getByOfferId($event->aggregateId());
        $retryCount = $saga->recordRetry($event->reason, $event->eventId()->toString());

        if ($retryCount < self::RETRY_MAX) {
            $this->logger->warning('Saga recorded failed step before final retry threshold', [
                'offerId' => $event->aggregateId(),
                'failedStep' => $event->failedStep->value,
                'retryCount' => $retryCount,
                'retryMax' => self::RETRY_MAX,
            ]);
        }

        if (GardenOfferSagaStep::EmailSending === $event->failedStep) {
            $offer->markReadyButNotSent($event->reason);
            $saga->finishReadyButNotSent($event->reason, $event->eventId()->toString());
        } else {
            $offer->fail($event->reason);
            $saga->fail($event->reason, $event->eventId()->toString());
        }

        $this->offers->save($offer);
        $this->sagas->save($saga);
    }
}
