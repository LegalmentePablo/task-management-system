<?php

declare(strict_types=1);

namespace App\Service\Auth;

use App\Entity\PasswordResetRequest;
use App\Entity\User;
use App\Repository\PasswordResetRequestRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class PasswordResetService
{
    private const REQUEST_TTL = 1800;

    public function __construct(
        private readonly UserRepository $users,
        private readonly PasswordResetRequestRepository $requests,
        private readonly TokenHasher $hasher,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly EntityManagerInterface $em,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function startReset(string $email): void
    {
        $user = $this->users->findByEmail($email);
        if ($user === null || !$user->isActive()) {
            $this->logger->info('password_reset.attempt_unknown_email', ['email_hash' => hash('sha256', strtolower($email))]);

            return;
        }

        $raw = $this->hasher->generate();
        $request = new PasswordResetRequest(
            $user,
            $this->hasher->hash($raw),
            new \DateTimeImmutable(sprintf('+%d seconds', self::REQUEST_TTL)),
        );

        $this->requests->save($request);

        $this->logger->info('password_reset.token_issued', [
            'user_id' => $user->getId(),
            'reset_token' => $raw,
        ]);
    }

    public function completeReset(string $rawToken, string $newPassword): bool
    {
        $request = $this->requests->findUsableByHash($this->hasher->hash($rawToken));
        if ($request === null) {
            return false;
        }

        $user = $request->getUser();
        $user->setPasswordHash($this->passwordHasher->hashPassword($user, $newPassword));
        $request->consume();
        $this->em->flush();

        return true;
    }
}
