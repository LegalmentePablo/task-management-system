<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\DTO\ForgotPasswordPayload;
use App\DTO\LoginPayload;
use App\DTO\RefreshPayload;
use App\DTO\RegisterUserPayload;
use App\DTO\ResetPasswordPayload;
use App\Entity\User;
use App\Repository\UserRepository;
use App\Service\ApiResponder;
use App\Service\Auth\PasswordResetService;
use App\Service\Auth\RefreshTokenService;
use App\Service\PayloadDeserializer;
use Doctrine\ORM\EntityManagerInterface;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/auth')]
final class AuthController extends AbstractController
{
    public function __construct(
        private readonly PayloadDeserializer $deserializer,
        private readonly ApiResponder $responder,
        private readonly UserRepository $users,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly JWTTokenManagerInterface $jwtManager,
        private readonly RefreshTokenService $refreshTokens,
        private readonly PasswordResetService $passwordReset,
        private readonly EntityManagerInterface $em,
    ) {
    }

    #[Route('/register', methods: ['POST'])]
    public function register(Request $request): JsonResponse
    {
        [$payload, $errors] = $this->deserializer->fromRequest($request, RegisterUserPayload::class);
        if ($payload === null) {
            return $this->responder->fail('validation_failed', 'Validation failed.', $errors, 422);
        }

        if ($this->users->findByEmail($payload->email) !== null) {
            return $this->responder->fail('email_in_use', 'Email is already registered.', [], 409);
        }

        $user = new User();
        $user->setEmail($payload->email);
        $user->setFullName($payload->fullName);
        $user->setRoles(['ROLE_USER']);
        $user->setPasswordHash($this->passwordHasher->hashPassword($user, $payload->password));

        $this->users->save($user);

        return $this->responder->ok(['id' => $user->getId(), 'email' => $user->getEmail()], status: 201);
    }

    #[Route('/login', methods: ['POST'])]
    public function login(Request $request): JsonResponse
    {
        [$payload, $errors] = $this->deserializer->fromRequest($request, LoginPayload::class);
        if ($payload === null) {
            return $this->responder->fail('validation_failed', 'Validation failed.', $errors, 422);
        }

        $user = $this->users->findByEmail($payload->email);
        if ($user === null || !$user->isActive() || !$this->passwordHasher->isPasswordValid($user, $payload->password)) {
            return $this->responder->fail('invalid_credentials', 'Email or password is incorrect.', [], 401);
        }

        $refresh = $this->refreshTokens->issue($user, $request);

        return $this->responder->ok([
            'token' => $this->jwtManager->create($user),
            'refresh_token' => $refresh['rawToken'],
            'user' => $this->presentUser($user),
        ]);
    }

    #[Route('/refresh', methods: ['POST'])]
    public function refresh(Request $request): JsonResponse
    {
        [$payload, $errors] = $this->deserializer->fromRequest($request, RefreshPayload::class);
        if ($payload === null) {
            return $this->responder->fail('validation_failed', 'Validation failed.', $errors, 422);
        }

        $current = $this->refreshTokens->findByRawToken($payload->refreshToken);
        if ($current === null) {
            return $this->responder->fail('invalid_refresh_token', 'Refresh token is invalid or expired.', [], 401);
        }

        $rotated = $this->refreshTokens->rotate($current, $request);
        $user = $rotated['entity']->getUser();

        return $this->responder->ok([
            'token' => $this->jwtManager->create($user),
            'refresh_token' => $rotated['rawToken'],
        ]);
    }

    #[Route('/logout', methods: ['POST'])]
    public function logout(Request $request): JsonResponse
    {
        [$payload] = $this->deserializer->fromRequest($request, RefreshPayload::class);
        if ($payload === null) {
            return $this->responder->ok(null, status: 204);
        }

        $token = $this->refreshTokens->findByRawToken($payload->refreshToken);
        if ($token !== null) {
            $this->refreshTokens->revoke($token);
        }

        return $this->responder->ok(null, status: 204);
    }

    #[Route('/forgot-password', methods: ['POST'])]
    public function forgot(Request $request): JsonResponse
    {
        [$payload, $errors] = $this->deserializer->fromRequest($request, ForgotPasswordPayload::class);
        if ($payload === null) {
            return $this->responder->fail('validation_failed', 'Validation failed.', $errors, 422);
        }

        $this->passwordReset->startReset($payload->email);

        return $this->responder->ok(['accepted' => true]);
    }

    #[Route('/reset-password', methods: ['POST'])]
    public function reset(Request $request): JsonResponse
    {
        [$payload, $errors] = $this->deserializer->fromRequest($request, ResetPasswordPayload::class);
        if ($payload === null) {
            return $this->responder->fail('validation_failed', 'Validation failed.', $errors, 422);
        }

        $ok = $this->passwordReset->completeReset($payload->token, $payload->password);
        if (!$ok) {
            return $this->responder->fail('invalid_reset_token', 'Reset token is invalid or expired.', [], 400);
        }

        return $this->responder->ok(['accepted' => true]);
    }

    #[Route('/me', methods: ['GET'])]
    public function me(): JsonResponse
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            return $this->responder->fail('unauthenticated', 'Authentication required.', [], 401);
        }

        return $this->responder->ok($this->presentUser($user));
    }

    /**
     * @return array<string, mixed>
     */
    private function presentUser(User $user): array
    {
        return [
            'id' => $user->getId(),
            'email' => $user->getEmail(),
            'full_name' => $user->getFullName(),
            'roles' => $user->getRoles(),
        ];
    }
}
