<?php

declare(strict_types=1);

namespace App\Service;

use App\DTO\TaskPayload;
use App\Entity\Task;
use App\Entity\TaskPriority;
use App\Entity\TaskStatus;
use App\Entity\User;
use App\Repository\CategoryRepository;
use App\Repository\TaskRepository;
use App\Repository\UserRepository;

final class TaskService
{
    public function __construct(
        private readonly TaskRepository $tasks,
        private readonly UserRepository $users,
        private readonly CategoryRepository $categories,
    ) {
    }

    public function create(TaskPayload $payload, User $author): Task
    {
        $task = new Task();
        $task->setCreatedBy($author);
        $this->hydrateFromPayload($task, $payload);
        $this->tasks->save($task);

        return $task;
    }

    public function update(Task $task, TaskPayload $payload): Task
    {
        $this->hydrateFromPayload($task, $payload);
        $this->tasks->save($task);

        return $task;
    }

    public function changeStatus(Task $task, TaskStatus $status): Task
    {
        $task->setStatus($status);
        $this->tasks->save($task);

        return $task;
    }

    public function delete(Task $task): void
    {
        $this->tasks->remove($task);
    }

    private function hydrateFromPayload(Task $task, TaskPayload $payload): void
    {
        $task->setTitle($payload->title);
        $task->setDescription($payload->description);
        $task->setPriority(TaskPriority::from($payload->priority));
        $task->setStatus(TaskStatus::from($payload->status));
        $task->setDueDate($payload->dueDate !== null ? new \DateTimeImmutable($payload->dueDate) : null);

        if ($payload->assignedToId !== null) {
            $assignee = $this->users->find((int) $payload->assignedToId);
            if ($assignee === null) {
                throw new \DomainException('Assignee not found.');
            }
            $task->setAssignedTo($assignee);
        } else {
            $task->setAssignedTo(null);
        }

        $task->clearCategories();
        if ($payload->categoryIds !== []) {
            foreach ($this->categories->findByIds($payload->categoryIds) as $category) {
                $task->addCategory($category);
            }
        }
    }
}
