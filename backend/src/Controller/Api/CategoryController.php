<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\DTO\CategoryPayload;
use App\Entity\Category;
use App\Repository\CategoryRepository;
use App\Service\ApiResponder;
use App\Service\PayloadDeserializer;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/categories')]
final class CategoryController extends AbstractController
{
    public function __construct(
        private readonly CategoryRepository $repository,
        private readonly PayloadDeserializer $deserializer,
        private readonly ApiResponder $responder,
    ) {
    }

    #[Route('', methods: ['GET'])]
    public function list(): JsonResponse
    {
        $items = $this->repository->findBy([], ['name' => 'ASC']);

        return $this->responder->ok(array_map(fn (Category $c): array => $this->present($c), $items));
    }

    #[Route('', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function create(Request $request): JsonResponse
    {
        [$payload, $errors] = $this->deserializer->fromRequest($request, CategoryPayload::class);
        if ($payload === null) {
            return $this->responder->fail('validation_failed', 'Validation failed.', $errors, 422);
        }

        if ($this->repository->findBySlug($payload->slug) !== null) {
            return $this->responder->fail('slug_in_use', 'Slug already exists.', [], 409);
        }

        $category = (new Category())
            ->setName($payload->name)
            ->setSlug($payload->slug)
            ->setColor($payload->color);

        $this->repository->save($category);

        return $this->responder->ok($this->present($category), status: 201);
    }

    #[Route('/{id<[1-9]\d{0,18}>}', methods: ['PUT'])]
    #[IsGranted('ROLE_ADMIN')]
    public function update(int $id, Request $request): JsonResponse
    {
        $category = $this->repository->find($id);
        if ($category === null) {
            return $this->responder->fail('not_found', 'Category not found.', [], 404);
        }

        [$payload, $errors] = $this->deserializer->fromRequest($request, CategoryPayload::class);
        if ($payload === null) {
            return $this->responder->fail('validation_failed', 'Validation failed.', $errors, 422);
        }

        $existingBySlug = $this->repository->findBySlug($payload->slug);
        if ($existingBySlug !== null && $existingBySlug->getId() !== $category->getId()) {
            return $this->responder->fail('slug_in_use', 'Slug already exists.', [], 409);
        }

        $category->setName($payload->name)->setSlug($payload->slug)->setColor($payload->color);
        $this->repository->save($category);

        return $this->responder->ok($this->present($category));
    }

    #[Route('/{id<[1-9]\d{0,18}>}', methods: ['DELETE'])]
    #[IsGranted('ROLE_ADMIN')]
    public function delete(int $id): JsonResponse
    {
        $category = $this->repository->find($id);
        if ($category === null) {
            return $this->responder->fail('not_found', 'Category not found.', [], 404);
        }

        $this->repository->remove($category);

        return $this->responder->ok(null, status: 204);
    }

    /**
     * @return array<string, mixed>
     */
    private function present(Category $c): array
    {
        return [
            'id' => $c->getId(),
            'name' => $c->getName(),
            'slug' => $c->getSlug(),
            'color' => $c->getColor(),
            'created_at' => $c->getCreatedAt()->format(DATE_ATOM),
        ];
    }
}
