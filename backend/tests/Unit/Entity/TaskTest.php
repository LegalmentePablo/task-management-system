<?php

declare(strict_types=1);

namespace App\Tests\Unit\Entity;

use App\Entity\Task;
use App\Entity\TaskPriority;
use App\Entity\TaskStatus;
use PHPUnit\Framework\TestCase;

final class TaskTest extends TestCase
{
    public function testOverdueDetectionIgnoresCompletedTasks(): void
    {
        $task = new Task();
        $task->setTitle('Sample');
        $task->setPriority(TaskPriority::Medium);
        $task->setDueDate(new \DateTimeImmutable('-3 days'));
        $task->setStatus(TaskStatus::Completed);

        $this->assertFalse($task->isOverdue(new \DateTimeImmutable('today')));
    }

    public function testOverdueDetectionFlagsPastDates(): void
    {
        $task = new Task();
        $task->setTitle('Sample');
        $task->setPriority(TaskPriority::High);
        $task->setDueDate(new \DateTimeImmutable('-1 day'));
        $task->setStatus(TaskStatus::Pending);

        $this->assertTrue($task->isOverdue(new \DateTimeImmutable('today')));
    }

    public function testStatusToCompletedSetsTimestamp(): void
    {
        $task = new Task();
        $task->setTitle('Sample');
        $task->setPriority(TaskPriority::Low);
        $task->setStatus(TaskStatus::Completed);

        $this->assertNotNull($task->getCompletedAt());
    }
}
