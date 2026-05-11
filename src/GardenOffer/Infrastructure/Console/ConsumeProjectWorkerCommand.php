<?php

declare(strict_types=1);

namespace App\GardenOffer\Infrastructure\Console;

use App\GardenOffer\Application\Command\CreateGardenProjectCommand;
use App\GardenOffer\Application\Handler\CreateGardenProjectHandler;
use App\Shared\Infrastructure\Kafka\KafkaEventConsumer;
use App\Shared\Infrastructure\Kafka\KafkaTopic;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:kafka:consume:project', description: 'Consume garden project creation requests.')]
final class ConsumeProjectWorkerCommand extends Command
{
    public function __construct(
        private readonly KafkaEventConsumer $consumer,
        private readonly CreateGardenProjectHandler $handler,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->consumer->consume([KafkaTopic::GARDEN_PROJECT_CREATE_REQUESTED], 'project-workers', function (object $event): void {
            if ($event instanceof CreateGardenProjectCommand) {
                ($this->handler)($event);
            }
        });

        return Command::SUCCESS;
    }
}
