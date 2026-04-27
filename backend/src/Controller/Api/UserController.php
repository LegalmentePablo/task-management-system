<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\DTO\RoleUpdatePayload;
use App\Entity\User;
use App\Repository\UserRepository;
use App\Service\ApiResponder;
use App\Service\PayloadDeserializer;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/users')]
#[IsGranted('ROLE_ADMIN')]
final class UserController extends AbstractController
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly PayloadDeserializer $deserializer,
        private readonly ApiResponder $responder,
        private readonly EntityManagerInterface $em,
    ) {
    }

    #[Route('', methods: ['GET'])]
    public function list(): JsonResponse
    {
        $items = $this->users->findBy([], ['fullName' => 'ASC']);

        return $this->responder->ok(array_map(fn (User $u): array => $this->present($u), $items));
    }

    #[Route('/{id<[1-9]\d{0,18}>}/role', methods: ['PATCH'])]
    public function setRole(int $id, Request $request): JsonResponse
    {
        $user = $this->users->find($id);
        if ($user === null) {
            return $this->responder->fail('not_found', 'User not found.', [], 404);
        }

        [$payload, $errors] = $this->deserializer->fromRequest($request, RoleUpdatePayload::class);
        if ($payload === null) {
            return $this->responder->fail('validation_failed', 'Validation failed.', $errors, 422);
        }

        $user->setRoles($payload->roles);
        $this->em->flush();

        return $this->responder->ok($this->present($user));
    }

    /**
     * @return array<string, mixed>
     */
    private function present(User $u): array
    {
        return [
            'id' => $u->getId(),
            'email' => $u->getEmail(),
            'full_name' => $u->getFullName(),
            'roles' => $u->getRoles(),
            'is_active' => $u->isActive(),
        ];
    }
}
