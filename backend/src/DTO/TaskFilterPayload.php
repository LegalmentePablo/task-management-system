<?php

declare(strict_types=1);

namespace App\DTO;

use App\Entity\TaskPriority;
use App\Entity\TaskStatus;
use Symfony\Component\Validator\Constraints as Assert;

final class TaskFilterPayload
{
    public function __construct(
        #[Assert\Regex(pattern: '/^(pending|in_progress|completed|cancelled)$/', message: 'Invalid status filter.')]
        public readonly ?string $status = null,

        #[Assert\Regex(pattern: '/^(low|medium|high|critical)$/', message: 'Invalid priority filter.')]
        public readonly ?string $priority = null,

        #[Assert\Regex(pattern: '/^[1-9]\d{0,18}$/', message: 'Invalid assignee filter.')]
        public readonly ?string $assignedTo = null,

        #[Assert\Regex(pattern: '/^\d{4}-\d{2}-\d{2}$/', message: 'Invalid due_from date.')]
        public readonly ?string $dueFrom = null,

        #[Assert\Regex(pattern: '/^\d{4}-\d{2}-\d{2}$/', message: 'Invalid due_to date.')]
        public readonly ?string $dueTo = null,

        #[Assert\Length(max: 120)]
        #[Assert\Regex(pattern: '/^[\p{L}\p{N} _\-\.]*$/u', message: 'Search contains forbidden characters.')]
        public readonly ?string $search = null,

        #[Assert\Choice(['createdAt', 'dueDate', 'priority', 'title', 'status'])]
        public readonly string $sort = 'createdAt',

        #[Assert\Choice(['asc', 'desc', 'ASC', 'DESC'])]
        public readonly string $order = 'desc',

        #[Assert\Range(min: 1, max: 10000)]
        public readonly int $page = 1,

        #[Assert\Range(min: 1, max: 100)]
        public readonly int $limit = 20,
    ) {
    }

    public function toRepositoryArgs(): array
    {
        return [
            'status' => $this->status !== null ? TaskStatus::from($this->status) : null,
            'priority' => $this->priority !== null ? TaskPriority::from($this->priority) : null,
            'assignedTo' => $this->assignedTo !== null ? (int) $this->assignedTo : null,
            'dueFrom' => $this->dueFrom !== null ? new \DateTimeImmutable($this->dueFrom) : null,
            'dueTo' => $this->dueTo !== null ? new \DateTimeImmutable($this->dueTo) : null,
            'search' => $this->search,
            'sort' => $this->sort,
            'order' => strtoupper($this->order),
            'page' => $this->page,
            'limit' => $this->limit,
        ];
    }
}
