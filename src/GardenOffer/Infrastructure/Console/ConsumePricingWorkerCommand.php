<?php

declare(strict_types=1);

namespace App\GardenOffer\Infrastructure\Console;

use App\GardenOffer\Application\Command\CalculatePriceCommand;
use App\GardenOffer\Application\Handler\CalculatePriceHandler;
use App\Shared\Infrastructure\Kafka\KafkaEventConsumer;
use App\Shared\Infrastructure\Kafka\KafkaTopic;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:kafka:consume:pricing', description: 'Consume pricing requests.')]
final class ConsumePricingWorkerCommand extends Command
{
    public function __construct(
        private readonly KafkaEventConsumer $consumer,
        private readonly CalculatePriceHandler $handler,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->consumer->consume([KafkaTopic::GARDEN_PRICE_CALCULATE_REQUESTED], 'pricing-workers', function (object $event): void {
            if ($event instanceof CalculatePriceCommand) {
                ($this->handler)($event);
            }
        });

        return Command::SUCCESS;
    }
}
