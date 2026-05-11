<?php

declare(strict_types=1);

namespace App\Tests\GardenOffer\Application\Saga;

use App\GardenOffer\Application\Command\CalculatePriceCommand;
use App\GardenOffer\Application\Command\CreateGardenProjectCommand;
use App\GardenOffer\Application\Repository\GardenOfferRepositoryInterface;
use App\GardenOffer\Application\Repository\GardenOfferSagaRepositoryInterface;
use App\GardenOffer\Application\Saga\GardenOfferSagaProcessManager;
use App\GardenOffer\Domain\Entity\GardenOffer;
use App\GardenOffer\Domain\Entity\GardenOfferSaga;
use App\GardenOffer\Domain\Enum\GardenOfferSagaStep;
use App\GardenOffer\Domain\Enum\GardenOfferStatus;
use App\GardenOffer\Domain\Event\GardenOfferRequested;
use App\GardenOffer\Domain\Event\OfferEmailSent;
use App\GardenOffer\Domain\Event\OfferStepFailed;
use App\GardenOffer\Domain\Event\PlantsProposed;
use App\Shared\Application\EventBus\EventPublisherInterface;
use App\Shared\Domain\Event\IntegrationEvent;
use App\Shared\Domain\ValueObject\EventId;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

final class GardenOfferSagaProcessManagerTest extends TestCase
{
    public function testGardenOfferRequestedPublishesCreateProjectRequest(): void
    {
        $fixture = $this->fixture();
        $event = new GardenOfferRequested(
            EventId::generate(),
            $fixture->offer->id(),
            $fixture->offer->id(),
            null,
            new DateTimeImmutable(),
            'client@example.com',
            25,
            'partial_shade',
            'sandy',
            'naturalistic',
        );

        $fixture->manager->handle($event);

        self::assertInstanceOf(CreateGardenProjectCommand::class, $fixture->publisher->published[0]);
        self::assertSame($fixture->offer->id(), $fixture->publisher->published[0]->aggregateId());
    }

    public function testPlantsProposedPublishesCalculatePriceRequest(): void
    {
        $fixture = $this->fixture();
        $event = new PlantsProposed(
            EventId::generate(),
            $fixture->offer->id(),
            $fixture->offer->id(),
            null,
            new DateTimeImmutable(),
            ['hosta', 'fern', 'heuchera'],
        );

        $fixture->manager->handle($event);

        self::assertInstanceOf(CalculatePriceCommand::class, $fixture->publisher->published[0]);
        self::assertSame(25, $fixture->publisher->published[0]->gardenAreaM2);
        self::assertSame(['hosta', 'fern', 'heuchera'], $fixture->publisher->published[0]->plants);
    }

    public function testOfferEmailSentCompletesOfferAndPublishesCompletion(): void
    {
        $fixture = $this->fixture();
        $event = new OfferEmailSent(
            EventId::generate(),
            $fixture->offer->id(),
            $fixture->offer->id(),
            null,
            new DateTimeImmutable(),
            'var/emails/'.$fixture->offer->id().'.log',
        );

        $fixture->manager->handle($event);

        self::assertSame(GardenOfferStatus::Completed, $fixture->offer->status());
        self::assertSame('completed', $fixture->saga->status());
        self::assertSame('GardenOfferCompleted', $fixture->publisher->published[0]->eventName());
    }

    public function testEmailFailureMarksOfferReadyButNotSent(): void
    {
        $fixture = $this->fixture();
        $event = new OfferStepFailed(
            EventId::generate(),
            $fixture->offer->id(),
            $fixture->offer->id(),
            null,
            new DateTimeImmutable(),
            GardenOfferSagaStep::EmailSending,
            'SMTP unavailable',
        );

        $fixture->manager->handle($event);

        self::assertSame(GardenOfferStatus::ReadyButNotSent, $fixture->offer->status());
        self::assertSame('ready_but_not_sent', $fixture->saga->status());
        self::assertSame('SMTP unavailable', $fixture->offer->failureReason());
    }

    private function fixture(): SagaFixture
    {
        $offer = new GardenOffer(
            '018f5774-2b40-7d5e-b5cc-9f16f2a7c201',
            'client@example.com',
            25,
            'partial_shade',
            'sandy',
            'naturalistic',
        );
        $saga = new GardenOfferSaga(
            '018f5774-2b40-7d5e-b5cc-9f16f2a7c202',
            $offer->id(),
            $offer->id(),
        );
        $publisher = new RecordingEventPublisher();
        $manager = new GardenOfferSagaProcessManager(
            new InMemoryOfferRepository($offer),
            new InMemorySagaRepository($saga),
            $publisher,
            new NullLogger(),
        );

        return new SagaFixture($manager, $offer, $saga, $publisher);
    }
}

final readonly class SagaFixture
{
    public function __construct(
        public GardenOfferSagaProcessManager $manager,
        public GardenOffer $offer,
        public GardenOfferSaga $saga,
        public RecordingEventPublisher $publisher,
    ) {
    }
}

final class RecordingEventPublisher implements EventPublisherInterface
{
    /**
     * @var array<int, IntegrationEvent>
     */
    public array $published = [];

    public function publish(IntegrationEvent $event): void
    {
        $this->published[] = $event;
    }
}

final readonly class InMemoryOfferRepository implements GardenOfferRepositoryInterface
{
    public function __construct(private GardenOffer $offer)
    {
    }

    public function save(GardenOffer $offer): void
    {
    }

    public function get(string $id): GardenOffer
    {
        return $this->offer;
    }
}

final readonly class InMemorySagaRepository implements GardenOfferSagaRepositoryInterface
{
    public function __construct(private GardenOfferSaga $saga)
    {
    }

    public function save(GardenOfferSaga $saga): void
    {
    }

    public function getByOfferId(string $offerId): GardenOfferSaga
    {
        return $this->saga;
    }
}
