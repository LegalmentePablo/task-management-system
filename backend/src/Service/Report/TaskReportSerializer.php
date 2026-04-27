<?php

declare(strict_types=1);

namespace App\Service\Report;

use App\Entity\Task;
use Dompdf\Dompdf;
use Dompdf\Options;

final class TaskReportSerializer
{
    /**
     * @param list<Task> $tasks
     *
     * @return array<int, array<string, mixed>>
     */
    public function toArray(array $tasks): array
    {
        $now = new \DateTimeImmutable();

        return array_map(static function (Task $task) use ($now): array {
            return [
                'id' => $task->getId(),
                'title' => $task->getTitle(),
                'status' => $task->getStatus()->value,
                'priority' => $task->getPriority()->value,
                'due_date' => $task->getDueDate()?->format('Y-m-d'),
                'assigned_to' => $task->getAssignedTo()?->getFullName(),
                'created_at' => $task->getCreatedAt()->format(DATE_ATOM),
                'overdue' => $task->isOverdue($now),
            ];
        }, $tasks);
    }

    /**
     * @param list<Task> $tasks
     */
    public function toCsv(array $tasks): string
    {
        $stream = fopen('php://temp', 'r+b');
        if ($stream === false) {
            throw new \RuntimeException('Unable to open temporary stream for CSV export.');
        }

        fputcsv($stream, ['id', 'title', 'status', 'priority', 'due_date', 'assigned_to', 'created_at', 'overdue']);
        foreach ($this->toArray($tasks) as $row) {
            fputcsv($stream, [
                $row['id'],
                $row['title'],
                $row['status'],
                $row['priority'],
                $row['due_date'] ?? '',
                $row['assigned_to'] ?? '',
                $row['created_at'],
                $row['overdue'] ? 'yes' : 'no',
            ]);
        }

        rewind($stream);
        $contents = stream_get_contents($stream);
        fclose($stream);

        return $contents !== false ? $contents : '';
    }

    /**
     * @param list<Task> $tasks
     */
    public function toPdf(array $tasks): string
    {
        $rows = $this->toArray($tasks);
        $generatedAt = (new \DateTimeImmutable())->format('Y-m-d H:i');
        $total = \count($rows);

        $body = '';
        foreach ($rows as $row) {
            $body .= sprintf(
                '<tr><td>%d</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td></tr>',
                (int) $row['id'],
                htmlspecialchars((string) $row['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
                htmlspecialchars((string) $row['status'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
                htmlspecialchars((string) $row['priority'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
                htmlspecialchars((string) ($row['due_date'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
                htmlspecialchars((string) ($row['assigned_to'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
                $row['overdue'] ? 'yes' : 'no'
            );
        }

        $html = <<<HTML
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><title>Tasks report</title>
<style>
  body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1f2937; }
  h1 { font-size: 16px; margin: 0 0 4px; }
  .meta { color: #6b7280; margin-bottom: 12px; font-size: 10px; }
  table { width: 100%; border-collapse: collapse; }
  th, td { border: 1px solid #d1d5db; padding: 4px 6px; text-align: left; vertical-align: top; }
  th { background: #f3f4f6; font-weight: 600; }
</style></head><body>
<h1>Tasks report</h1>
<div class="meta">Generated: {$generatedAt} &middot; Total: {$total}</div>
<table>
<thead><tr><th>ID</th><th>Title</th><th>Status</th><th>Priority</th><th>Due</th><th>Assigned</th><th>Overdue</th></tr></thead>
<tbody>{$body}</tbody>
</table>
</body></html>
HTML;

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('isHtml5ParserEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        return (string) $dompdf->output();
    }
}
