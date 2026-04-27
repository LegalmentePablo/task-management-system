<?php

declare(strict_types=1);

namespace App\DTO;

use App\Entity\TaskStatus;
use Symfony\Component\Validator\Constraints as Assert;

final class TaskStatusPayload
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Choice(callback: [TaskStatus::class, 'values'])]
        #[Assert\Regex(pattern: '/^(pending|in_progress|completed|cancelled)$/', message: 'Invalid status value.')]
        public readonly string $status = 'pending',
    ) {
    }
}
