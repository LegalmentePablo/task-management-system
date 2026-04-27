<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\DTO\TaskFilterPayload;
use App\DTO\TaskPayload;
use App\DTO\TaskStatusPayload;
use App\Entity\Task;
use App\Entity\TaskStatus;
use App\Entity\User;
use App\Repository\TaskRepository;
use App\Security\TaskVoter;
use App\Service\ApiResponder;
use App\Service\PayloadDeserializer;
use App\Service\TaskService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/tasks')]
final class TaskController extends AbstractController
{
    public function __construct(
        private readonly TaskRepository $tasks,
        private readonly TaskService $service,
        private readonly PayloadDeserializer $deserializer,
        private readonly ApiResponder $responder,
        private readonly ValidatorInterface $validator,
    ) {
    }

    #[Route('', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $filter = new TaskFilterPayload(
            status: $request->query->get('status'),
            priority: $request->query->get('priority'),
            assignedTo: $request->query->get('assigned_to'),
            dueFrom: $request->query->get('due_from'),
            dueTo: $request->query->get('due_to'),
            search: $request->query->get('search'),
            sort: $request->query->get('sort', 'createdAt'),
            order: $request->query->get('order', 'desc'),
            page: $request->query->getInt('page', 1),
            limit: $request->query->getInt('limit', 20),
        );

        $violations = $this->validator->validate($filter);
        if (\count($violations) > 0) {
            $errors = [];
            foreach ($violations as $violation) {
                $errors[(string) $violation->getPropertyPath()][] = (string) $violation->getMessage();
            }

            return $this->responder->fail('validation_failed', 'Invalid query parameters.', $errors, 422);
        }

        $pagination = $this->tasks->paginate($filter->toRepositoryArgs());

        return $this->responder->ok(
            array_map(fn (Task $t): array => $this->present($t), $pagination['items']),
            [
                'page' => $filter->page,
                'limit' => $filter->limit,
                'total' => $pagination['total'],
            ],
        );
    }

    #[Route('/{id<[1-9]\d{0,18}>}', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $task = $this->loadOrFail($id);
        if ($task instanceof JsonResponse) {
            return $task;
        }

        $this->denyAccessUnlessGranted(TaskVoter::VIEW, $task);

        return $this->responder->ok($this->present($task));
    }

    #[Route('', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        [$payload, $errors] = $this->deserializer->fromRequest($request, TaskPayload::class);
        if ($payload === null) {
            return $this->responder->fail('validation_failed', 'Validation failed.', $errors, 422);
        }

        $user = $this->getUser();
        if (!$user instanceof User) {
            return $this->responder->fail('unauthenticated', 'Authentication required.', [], 401);
        }

        $task = $this->service->create($payload, $user);

        return $this->responder->ok($this->present($task), status: 201);
    }

    #[Route('/{id<[1-9]\d{0,18}>}', methods: ['PUT'])]
    public function update(int $id, Request $request): JsonResponse
    {
        $task = $this->loadOrFail($id);
        if ($task instanceof JsonResponse) {
            return $task;
        }

        $this->denyAccessUnlessGranted(TaskVoter::EDIT, $task);

        [$payload, $errors] = $this->deserializer->fromRequest($request, TaskPayload::class);
        if ($payload === null) {
            return $this->responder->fail('validation_failed', 'Validation failed.', $errors, 422);
        }

        $this->service->update($task, $payload);

        return $this->responder->ok($this->present($task));
    }

    #[Route('/{id<[1-9]\d{0,18}>}/status', methods: ['PATCH'])]
    public function changeStatus(int $id, Request $request): JsonResponse
    {
        $task = $this->loadOrFail($id);
        if ($task instanceof JsonResponse) {
            return $task;
        }

        $this->denyAccessUnlessGranted(TaskVoter::EDIT, $task);

        [$payload, $errors] = $this->deserializer->fromRequest($request, TaskStatusPayload::class);
        if ($payload === null) {
            return $this->responder->fail('validation_failed', 'Validation failed.', $errors, 422);
        }

        $this->service->changeStatus($task, TaskStatus::from($payload->status));

        return $this->responder->ok($this->present($task));
    }

    #[Route('/{id<[1-9]\d{0,18}>}', methods: ['DELETE'])]
    public function delete(int $id): JsonResponse
    {
        $task = $this->loadOrFail($id);
        if ($task instanceof JsonResponse) {
            return $task;
        }

        $this->denyAccessUnlessGranted(TaskVoter::DELETE, $task);

        $this->service->delete($task);

        return $this->responder->ok(null, status: 204);
    }

    private function loadOrFail(int $id): Task|JsonResponse
    {
        $task = $this->tasks->find($id);

        return $task ?? $this->responder->fail('not_found', 'Task not found.', [], 404);
    }

    /**
     * @return array<string, mixed>
     */
    private function present(Task $task): array
    {
        return [
            'id' => $task->getId(),
            'title' => $task->getTitle(),
            'description' => $task->getDescription(),
            'status' => $task->getStatus()->value,
            'priority' => $task->getPriority()->value,
            'due_date' => $task->getDueDate()?->format('Y-m-d'),
            'completed_at' => $task->getCompletedAt()?->format(DATE_ATOM),
            'created_at' => $task->getCreatedAt()->format(DATE_ATOM),
            'updated_at' => $task->getUpdatedAt()->format(DATE_ATOM),
            'created_by' => [
                'id' => $task->getCreatedBy()->getId(),
                'full_name' => $task->getCreatedBy()->getFullName(),
            ],
            'assigned_to' => $task->getAssignedTo() === null ? null : [
                'id' => $task->getAssignedTo()->getId(),
                'full_name' => $task->getAssignedTo()->getFullName(),
            ],
            'categories' => array_map(
                static fn ($c): array => ['id' => $c->getId(), 'name' => $c->getName(), 'slug' => $c->getSlug(), 'color' => $c->getColor()],
                $task->getCategories()->toArray(),
            ),
        ];
    }
}
