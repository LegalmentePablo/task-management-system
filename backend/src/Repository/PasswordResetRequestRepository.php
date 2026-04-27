<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\PasswordResetRequest;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<PasswordResetRequest>
 */
final class PasswordResetRequestRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PasswordResetRequest::class);
    }

    public function findUsableByHash(string $tokenHash): ?PasswordResetRequest
    {
        $request = $this->findOneBy(['tokenHash' => $tokenHash]);
        if ($request === null) {
            return null;
        }

        return $request->isUsable(new \DateTimeImmutable()) ? $request : null;
    }

    public function save(PasswordResetRequest $request, bool $flush = true): void
    {
        $this->getEntityManager()->persist($request);
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }
}
