<?php

declare(strict_types=1);

namespace App\GardenOffer\Application\Handler;

use App\GardenOffer\Application\Command\GenerateOfferPdfCommand;
use App\GardenOffer\Application\Repository\GardenOfferRepositoryInterface;
use App\GardenOffer\Domain\Event\OfferPdfGenerated;
use App\Shared\Application\EventBus\EventPublisherInterface;
use App\Shared\Domain\ValueObject\EventId;
use DateTimeImmutable;
use Symfony\Component\Filesystem\Filesystem;

final readonly class GenerateOfferPdfHandler
{
    public function __construct(
        private GardenOfferRepositoryInterface $offers,
        private EventPublisherInterface $publisher,
        private string $projectDir,
    ) {
    }

    public function __invoke(GenerateOfferPdfCommand $command): void
    {
        $offer = $this->offers->get($command->aggregateId());
        $relativePath = sprintf('var/offers/%s.html', $offer->id());
        $absolutePath = $this->projectDir.'/'.$relativePath;

        $filesystem = new Filesystem();
        $filesystem->mkdir(dirname($absolutePath));
        $filesystem->dumpFile($absolutePath, sprintf(
            '<h1>Garden offer</h1><p>Customer: %s</p><p>Style: %s</p><p>Plants: %s</p><p>Price: %.2f</p>',
            htmlspecialchars($offer->customerEmail(), ENT_QUOTES),
            htmlspecialchars($offer->style(), ENT_QUOTES),
            htmlspecialchars(implode(', ', $offer->plantProposal() ?? []), ENT_QUOTES),
            ($offer->calculatedPriceCents() ?? 0) / 100,
        ));

        $offer->recordPdfGenerated($relativePath);
        $this->offers->save($offer);

        $this->publisher->publish(new OfferPdfGenerated(
            eventId: EventId::generate(),
            aggregateId: $command->aggregateId(),
            correlationId: $command->correlationId(),
            causationId: $command->eventId()->toString(),
            occurredAt: new DateTimeImmutable(),
            pdfPath: $relativePath,
        ));
    }
}
