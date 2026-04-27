<?php

declare(strict_types=1);

namespace App\DTO;

use App\Entity\TaskPriority;
use App\Entity\TaskStatus;
use Symfony\Component\Validator\Constraints as Assert;

final class TaskPayload
{
    /**
     * @param list<int> $categoryIds
     */
    public function __construct(
        #[Assert\NotBlank(message: 'Title is required.')]
        #[Assert\Length(min: 3, max: 180)]
        public readonly string $title = '',

        #[Assert\Length(max: 5000)]
        public readonly ?string $description = null,

        #[Assert\NotBlank]
        #[Assert\Choice(callback: [TaskStatus::class, 'values'], message: 'Invalid status.')]
        public readonly string $status = 'pending',

        #[Assert\NotBlank]
        #[Assert\Choice(callback: [TaskPriority::class, 'values'], message: 'Invalid priority.')]
        public readonly string $priority = 'medium',

        #[Assert\Regex(pattern: '/^\d{4}-\d{2}-\d{2}$/', message: 'Due date must be ISO format YYYY-MM-DD.')]
        public readonly ?string $dueDate = null,

        #[Assert\Regex(pattern: '/^[1-9]\d{0,18}$/', message: 'Invalid assignee id.')]
        public readonly ?string $assignedToId = null,

        #[Assert\All([
            new Assert\Type('integer'),
            new Assert\Positive(),
        ])]
        public readonly array $categoryIds = [],
    ) {
    }
}
