<?php

declare(strict_types=1);

namespace App\Service\Report;

use App\Entity\DailyReport;
use App\Repository\DailyReportRepository;
use App\Repository\TaskRepository;

final class DailyReportBuilder
{
    public function __construct(
        private readonly TaskRepository $tasks,
        private readonly DailyReportRepository $reports,
    ) {
    }

    public function buildAndStore(\DateTimeImmutable $date): DailyReport
    {
        $summary = $this->tasks->summarizeForDate($date);

        $report = new DailyReport(
            $date->setTime(0, 0),
            $summary['total'],
            $summary['completed'],
            $summary['pending'],
            $summary['overdue'],
            $summary,
        );

        $this->reports->replace($report);

        return $report;
    }
}
