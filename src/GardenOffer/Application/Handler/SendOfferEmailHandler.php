<?php

declare(strict_types=1);

namespace App\GardenOffer\Application\Handler;

use App\GardenOffer\Application\Command\SendOfferEmailCommand;
use App\GardenOffer\Application\Repository\GardenOfferRepositoryInterface;
use App\GardenOffer\Domain\Event\OfferEmailSent;
use App\Shared\Application\EventBus\EventPublisherInterface;
use App\Shared\Domain\ValueObject\EventId;
use DateTimeImmutable;
use Symfony\Component\Filesystem\Filesystem;

final readonly class SendOfferEmailHandler
{
    public function __construct(
        private GardenOfferRepositoryInterface $offers,
        private EventPublisherInterface $publisher,
        private string $projectDir,
    ) {
    }

    public function __invoke(SendOfferEmailCommand $command): void
    {
        $offer = $this->offers->get($command->aggregateId());
        $relativePath = sprintf('var/emails/%s.log', $offer->id());
        $absolutePath = $this->projectDir.'/'.$relativePath;

        $filesystem = new Filesystem();
        $filesystem->mkdir(dirname($absolutePath));
        $filesystem->dumpFile($absolutePath, sprintf(
            "To: %s\nSubject: Your garden offer\nPDF: %s\nPrice cents: %s\n",
            $offer->customerEmail(),
            $offer->pdfPath() ?? '',
            (string) ($offer->calculatedPriceCents() ?? 0),
        ));

        $offer->recordEmailSent();
        $this->offers->save($offer);

        $this->publisher->publish(new OfferEmailSent(
            eventId: EventId::generate(),
            aggregateId: $command->aggregateId(),
            correlationId: $command->correlationId(),
            causationId: $command->eventId()->toString(),
            occurredAt: new DateTimeImmutable(),
            emailLogPath: $relativePath,
        ));
    }
}
