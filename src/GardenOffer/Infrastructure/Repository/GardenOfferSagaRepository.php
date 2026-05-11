<?php

declare(strict_types=1);

namespace App\GardenOffer\Infrastructure\Repository;

use App\GardenOffer\Application\Repository\GardenOfferSagaRepositoryInterface;
use App\GardenOffer\Domain\Entity\GardenOfferSaga;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use RuntimeException;

/**
 * @extends ServiceEntityRepository<GardenOfferSaga>
 */
final class GardenOfferSagaRepository extends ServiceEntityRepository implements GardenOfferSagaRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, GardenOfferSaga::class);
    }

    public function save(GardenOfferSaga $saga): void
    {
        $this->getEntityManager()->persist($saga);
        $this->getEntityManager()->flush();
    }

    public function getByOfferId(string $offerId): GardenOfferSaga
    {
        $saga = $this->findOneBy(['offerId' => $offerId]);

        if (!$saga instanceof GardenOfferSaga) {
            throw new RuntimeException(sprintf('Garden offer saga for offer "%s" was not found.', $offerId));
        }

        return $saga;
    }
}
