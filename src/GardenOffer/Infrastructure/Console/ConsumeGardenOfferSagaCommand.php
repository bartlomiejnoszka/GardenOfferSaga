<?php

declare(strict_types=1);

namespace App\GardenOffer\Infrastructure\Console;

use App\GardenOffer\Application\Saga\GardenOfferSagaProcessManager;
use App\Shared\Infrastructure\Kafka\KafkaEventConsumer;
use App\Shared\Infrastructure\Kafka\KafkaTopic;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:kafka:consume:saga', description: 'Consume garden offer saga events.')]
final class ConsumeGardenOfferSagaCommand extends Command
{
    public function __construct(
        private readonly KafkaEventConsumer $consumer,
        private readonly GardenOfferSagaProcessManager $processManager,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->consumer->consume([
            KafkaTopic::GARDEN_OFFER_REQUESTED,
            KafkaTopic::GARDEN_PROJECT_CREATED,
            KafkaTopic::GARDEN_PLANTS_PROPOSED,
            KafkaTopic::GARDEN_PRICE_CALCULATED,
            KafkaTopic::GARDEN_OFFER_PDF_GENERATED,
            KafkaTopic::GARDEN_EMAIL_SENT,
            KafkaTopic::GARDEN_OFFER_FAILED,
        ], 'garden-offer-saga', $this->processManager->handle(...));

        return Command::SUCCESS;
    }
}
