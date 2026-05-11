<?php

declare(strict_types=1);

namespace App\GardenOffer\Infrastructure\Console;

use App\GardenOffer\Application\Command\ProposePlantsCommand;
use App\GardenOffer\Application\Handler\ProposePlantsHandler;
use App\Shared\Infrastructure\Kafka\KafkaEventConsumer;
use App\Shared\Infrastructure\Kafka\KafkaTopic;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:kafka:consume:plants', description: 'Consume plant proposal requests.')]
final class ConsumePlantProposalWorkerCommand extends Command
{
    public function __construct(
        private readonly KafkaEventConsumer $consumer,
        private readonly ProposePlantsHandler $handler,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->consumer->consume([KafkaTopic::GARDEN_PLANTS_PROPOSE_REQUESTED], 'plant-proposal-workers', function (object $event): void {
            if ($event instanceof ProposePlantsCommand) {
                ($this->handler)($event);
            }
        });

        return Command::SUCCESS;
    }
}
