<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\DTO\ReportFilterPayload;
use App\Entity\TaskPriority;
use App\Entity\TaskStatus;
use App\Repository\DailyReportRepository;
use App\Repository\TaskRepository;
use App\Service\ApiResponder;
use App\Service\Report\TaskReportSerializer;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/reports')]
final class ReportController extends AbstractController
{
    public function __construct(
        private readonly TaskRepository $tasks,
        private readonly DailyReportRepository $reports,
        private readonly TaskReportSerializer $serializer,
        private readonly ApiResponder $responder,
        private readonly ValidatorInterface $validator,
    ) {
    }

    #[Route('', methods: ['GET'])]
    public function generate(Request $request): JsonResponse|Response
    {
        $filter = new ReportFilterPayload(
            from: $request->query->get('from'),
            to: $request->query->get('to'),
            status: $request->query->get('status'),
            priority: $request->query->get('priority'),
            user: $request->query->get('user'),
            format: $request->query->get('format', 'json'),
        );

        $violations = $this->validator->validate($filter);
        if (\count($violations) > 0) {
            $errors = [];
            foreach ($violations as $violation) {
                $errors[(string) $violation->getPropertyPath()][] = (string) $violation->getMessage();
            }

            return $this->responder->fail('validation_failed', 'Invalid filters.', $errors, 422);
        }

        $args = [
            'status' => $filter->status !== null ? TaskStatus::from($filter->status) : null,
            'priority' => $filter->priority !== null ? TaskPriority::from($filter->priority) : null,
            'assignedTo' => $filter->user !== null ? (int) $filter->user : null,
            'dueFrom' => $filter->from !== null ? new \DateTimeImmutable($filter->from) : null,
            'dueTo' => $filter->to !== null ? new \DateTimeImmutable($filter->to) : null,
        ];

        $tasks = $this->tasks->findForReport($args);

        if ($filter->format === 'csv') {
            return new Response($this->serializer->toCsv($tasks), 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="tasks-report.csv"',
            ]);
        }

        if ($filter->format === 'pdf') {
            return new Response($this->serializer->toPdf($tasks), 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="tasks-report.pdf"',
            ]);
        }

        return $this->responder->ok($this->serializer->toArray($tasks), ['count' => \count($tasks)]);
    }

    #[Route('/daily/{date}', methods: ['GET'], requirements: ['date' => '\d{4}-\d{2}-\d{2}'])]
    public function daily(string $date): JsonResponse
    {
        $reportDate = new \DateTimeImmutable($date);
        $report = $this->reports->findByDate($reportDate);
        if ($report === null) {
            return $this->responder->fail('not_found', 'No report has been generated for that date yet.', [], 404);
        }

        return $this->responder->ok([
            'date' => $report->getReportDate()->format('Y-m-d'),
            'total_tasks' => $report->getTotalTasks(),
            'completed_tasks' => $report->getCompletedTasks(),
            'pending_tasks' => $report->getPendingTasks(),
            'overdue_tasks' => $report->getOverdueTasks(),
            'payload' => $report->getPayload(),
            'generated_at' => $report->getGeneratedAt()->format(DATE_ATOM),
        ]);
    }
}
