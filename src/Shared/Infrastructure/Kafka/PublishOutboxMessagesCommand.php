<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Kafka;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:kafka:outbox:publish', description: 'Publish pending outbox events to Kafka.')]
final class PublishOutboxMessagesCommand extends Command
{
    private const MAX_ATTEMPTS = 3;

    public function __construct(
        private readonly OutboxMessageRepository $outbox,
        private readonly KafkaProducerClientInterface $producer,
        private readonly DeadLetterPublisher $deadLetters,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('once', null, InputOption::VALUE_NONE, 'Publish one batch and exit.');
        $this->addOption('limit', null, InputOption::VALUE_REQUIRED, 'Batch size.', '100');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        do {
            $messages = $this->outbox->pending((int) $input->getOption('limit'));

            foreach ($messages as $message) {
                try {
                    $this->producer->produce($message->topic(), $message->key(), $message->payload(), $message->headers());
                    $message->markPublished();
                    $this->outbox->save($message);
                    $output->writeln(sprintf('Published %s to %s', $message->eventId(), $message->topic()));
                } catch (\Throwable $throwable) {
                    $message->markFailed($throwable->getMessage(), self::MAX_ATTEMPTS);
                    $this->outbox->save($message);

                    if ($message->attempts() >= self::MAX_ATTEMPTS) {
                        $this->deadLetters->publish(
                            $message->key(),
                            $message->payload(),
                            $throwable->getMessage(),
                            ['source' => 'outbox', 'eventId' => $message->eventId(), 'topic' => $message->topic()],
                        );
                    }
                }
            }

            if ($input->getOption('once')) {
                break;
            }

            sleep(1);
        } while (true);

        return Command::SUCCESS;
    }
}
