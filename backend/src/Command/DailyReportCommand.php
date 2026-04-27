<?php

declare(strict_types=1);

namespace App\Command;

use App\Service\Report\DailyReportBuilder;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:reports:daily',
    description: 'Consolidates daily task statistics and stores them.',
)]
final class DailyReportCommand extends Command
{
    public function __construct(private readonly DailyReportBuilder $builder)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('date', null, InputOption::VALUE_REQUIRED, 'Report date (YYYY-MM-DD). Defaults to today.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $rawDate = $input->getOption('date');

        if ($rawDate !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $rawDate) !== 1) {
            $io->error('--date must use YYYY-MM-DD format.');

            return Command::FAILURE;
        }

        $date = $rawDate !== null ? new \DateTimeImmutable((string) $rawDate) : new \DateTimeImmutable('today');

        $report = $this->builder->buildAndStore($date);

        $io->success(sprintf('Daily report generated for %s.', $report->getReportDate()->format('Y-m-d')));
        $io->table(
            ['metric', 'value'],
            [
                ['total', $report->getTotalTasks()],
                ['completed', $report->getCompletedTasks()],
                ['pending', $report->getPendingTasks()],
                ['overdue', $report->getOverdueTasks()],
            ],
        );

        return Command::SUCCESS;
    }
}
