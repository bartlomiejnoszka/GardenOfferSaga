<?php

declare(strict_types=1);

namespace App\GardenOffer\Infrastructure\Repository;

use App\GardenOffer\Application\Repository\GardenOfferRepositoryInterface;
use App\GardenOffer\Domain\Entity\GardenOffer;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use RuntimeException;

/**
 * @extends ServiceEntityRepository<GardenOffer>
 */
final class GardenOfferRepository extends ServiceEntityRepository implements GardenOfferRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, GardenOffer::class);
    }

    public function save(GardenOffer $offer): void
    {
        $this->getEntityManager()->persist($offer);
        $this->getEntityManager()->flush();
    }

    public function get(string $id): GardenOffer
    {
        $offer = $this->find($id);

        if (!$offer instanceof GardenOffer) {
            throw new RuntimeException(sprintf('Garden offer "%s" was not found.', $id));
        }

        return $offer;
    }
}
