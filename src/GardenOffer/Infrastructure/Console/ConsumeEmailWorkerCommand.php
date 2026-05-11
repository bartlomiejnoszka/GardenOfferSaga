<?php

declare(strict_types=1);

namespace App\GardenOffer\Infrastructure\Console;

use App\GardenOffer\Application\Command\SendOfferEmailCommand;
use App\GardenOffer\Application\Handler\SendOfferEmailHandler;
use App\GardenOffer\Domain\Enum\GardenOfferSagaStep;
use App\GardenOffer\Domain\Event\OfferStepFailed;
use App\Shared\Application\EventBus\EventPublisherInterface;
use App\Shared\Domain\ValueObject\EventId;
use App\Shared\Infrastructure\Kafka\KafkaEventConsumer;
use App\Shared\Infrastructure\Kafka\KafkaTopic;
use DateTimeImmutable;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Throwable;

#[AsCommand(name: 'app:kafka:consume:email', description: 'Consume offer email sending requests.')]
final class ConsumeEmailWorkerCommand extends Command
{
    public function __construct(
        private readonly KafkaEventConsumer $consumer,
        private readonly SendOfferEmailHandler $handler,
        private readonly EventPublisherInterface $publisher,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->consumer->consume([KafkaTopic::GARDEN_EMAIL_SEND_REQUESTED], 'email-workers', function (object $event): void {
            if (!$event instanceof SendOfferEmailCommand) {
                return;
            }

            try {
                ($this->handler)($event);
            } catch (Throwable $throwable) {
                $this->publisher->publish(new OfferStepFailed(
                    EventId::generate(),
                    $event->aggregateId(),
                    $event->correlationId(),
                    $event->eventId()->toString(),
                    new DateTimeImmutable(),
                    GardenOfferSagaStep::EmailSending,
                    $throwable->getMessage(),
                ));
            }
        });

        return Command::SUCCESS;
    }
}
