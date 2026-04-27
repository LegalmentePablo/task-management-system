<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\RefreshToken;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<RefreshToken>
 */
final class RefreshTokenRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, RefreshToken::class);
    }

    public function findUsableByHash(string $tokenHash): ?RefreshToken
    {
        $token = $this->findOneBy(['tokenHash' => $tokenHash]);
        if ($token === null) {
            return null;
        }

        return $token->isUsable(new \DateTimeImmutable()) ? $token : null;
    }

    public function save(RefreshToken $token, bool $flush = true): void
    {
        $this->getEntityManager()->persist($token);
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function purgeExpired(\DateTimeImmutable $now): int
    {
        return (int) $this->getEntityManager()
            ->createQuery('DELETE App\Entity\RefreshToken r WHERE r.expiresAt < :now')
            ->setParameter('now', $now)
            ->execute();
    }
}
