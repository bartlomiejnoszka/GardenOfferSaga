<?php

declare(strict_types=1);

namespace App\GardenOffer\Infrastructure\Controller;

use App\GardenOffer\Application\Command\RequestGardenOfferCommand;
use App\GardenOffer\Application\Handler\RequestGardenOfferHandler;
use App\GardenOffer\Infrastructure\Repository\GardenOfferRepository;
use JsonException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final readonly class RequestGardenOfferController
{
    public function __construct(
        private RequestGardenOfferHandler $handler,
        private GardenOfferRepository $offers,
    ) {
    }

    #[Route('/api/garden-offers', name: 'garden_offer_request', methods: ['POST'])]
    public function request(Request $request): JsonResponse
    {
        try {
            /** @var array<string, mixed> $payload */
            $payload = json_decode($request->getContent(), true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return new JsonResponse(['error' => 'Invalid JSON body.'], 400);
        }

        foreach (['customerEmail', 'gardenAreaM2', 'sunExposure', 'soilType', 'style'] as $field) {
            if (!array_key_exists($field, $payload)) {
                return new JsonResponse(['error' => sprintf('Missing field "%s".', $field)], 400);
            }
        }

        $offerId = ($this->handler)(new RequestGardenOfferCommand(
            customerEmail: (string) $payload['customerEmail'],
            gardenAreaM2: (int) $payload['gardenAreaM2'],
            sunExposure: (string) $payload['sunExposure'],
            soilType: (string) $payload['soilType'],
            style: (string) $payload['style'],
        ));

        return new JsonResponse([
            'offerId' => $offerId,
            'status' => 'requested',
        ], 202);
    }

    #[Route('/api/garden-offers/{id}', name: 'garden_offer_status', methods: ['GET'])]
    public function status(string $id): JsonResponse
    {
        $offer = $this->offers->find($id);

        if (null === $offer) {
            return new JsonResponse(['error' => 'Garden offer not found.'], 404);
        }

        return new JsonResponse([
            'offerId' => $offer->id(),
            'status' => $offer->status()->value,
            'plantProposal' => $offer->plantProposal() ?? [],
            'calculatedPriceCents' => $offer->calculatedPriceCents(),
            'pdfPath' => $offer->pdfPath(),
            'failureReason' => $offer->failureReason(),
        ]);
    }
}
