<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\DailyReportRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: DailyReportRepository::class)]
#[ORM\Table(name: 'daily_reports')]
class DailyReport
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'bigint', options: ['unsigned' => true])]
    private ?int $id = null;

    #[ORM\Column(name: 'report_date', type: 'date_immutable', unique: true)]
    private \DateTimeImmutable $reportDate;

    #[ORM\Column(name: 'total_tasks', type: 'integer')]
    private int $totalTasks;

    #[ORM\Column(name: 'completed_tasks', type: 'integer')]
    private int $completedTasks;

    #[ORM\Column(name: 'pending_tasks', type: 'integer')]
    private int $pendingTasks;

    #[ORM\Column(name: 'overdue_tasks', type: 'integer')]
    private int $overdueTasks;

    /** @var array<string, mixed> */
    #[ORM\Column(type: 'json')]
    private array $payload;

    #[ORM\Column(name: 'generated_at', type: 'datetime_immutable')]
    private \DateTimeImmutable $generatedAt;

    /**
     * @param array<string, mixed> $payload
     */
    public function __construct(
        \DateTimeImmutable $reportDate,
        int $totalTasks,
        int $completedTasks,
        int $pendingTasks,
        int $overdueTasks,
        array $payload,
    ) {
        $this->reportDate = $reportDate;
        $this->totalTasks = $totalTasks;
        $this->completedTasks = $completedTasks;
        $this->pendingTasks = $pendingTasks;
        $this->overdueTasks = $overdueTasks;
        $this->payload = $payload;
        $this->generatedAt = new \DateTimeImmutable();
    }

    public function getReportDate(): \DateTimeImmutable
    {
        return $this->reportDate;
    }

    public function getTotalTasks(): int
    {
        return $this->totalTasks;
    }

    public function getCompletedTasks(): int
    {
        return $this->completedTasks;
    }

    public function getPendingTasks(): int
    {
        return $this->pendingTasks;
    }

    public function getOverdueTasks(): int
    {
        return $this->overdueTasks;
    }

    /**
     * @return array<string, mixed>
     */
    public function getPayload(): array
    {
        return $this->payload;
    }

    public function getGeneratedAt(): \DateTimeImmutable
    {
        return $this->generatedAt;
    }
}
