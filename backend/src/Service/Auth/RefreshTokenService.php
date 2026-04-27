<?php

declare(strict_types=1);

namespace App\Service\Auth;

use App\Entity\RefreshToken;
use App\Entity\User;
use App\Repository\RefreshTokenRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;

final class RefreshTokenService
{
    public function __construct(
        private readonly RefreshTokenRepository $repository,
        private readonly EntityManagerInterface $em,
        private readonly TokenHasher $hasher,
        private readonly int $ttlSeconds,
    ) {
    }

    /**
     * @return array{rawToken: string, entity: RefreshToken}
     */
    public function issue(User $user, ?Request $request = null): array
    {
        $raw = $this->hasher->generate();
        $expiresAt = new \DateTimeImmutable(sprintf('+%d seconds', $this->ttlSeconds));

        $entity = new RefreshToken($user, $this->hasher->hash($raw), $expiresAt);
        $entity->setContext(
            $request?->headers->get('User-Agent'),
            $request?->getClientIp(),
        );

        $this->repository->save($entity);

        return ['rawToken' => $raw, 'entity' => $entity];
    }

    /**
     * @return array{rawToken: string, entity: RefreshToken}
     */
    public function rotate(RefreshToken $current, ?Request $request = null): array
    {
        $current->revoke();
        $this->em->flush();

        return $this->issue($current->getUser(), $request);
    }

    public function findByRawToken(string $rawToken): ?RefreshToken
    {
        return $this->repository->findUsableByHash($this->hasher->hash($rawToken));
    }

    public function revoke(RefreshToken $token): void
    {
        $token->revoke();
        $this->em->flush();
    }
}
