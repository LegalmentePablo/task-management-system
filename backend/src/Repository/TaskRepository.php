<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Task;
use App\Entity\TaskPriority;
use App\Entity\TaskStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Task>
 *
 * @phpstan-type TaskFilters array{
 *     status?: ?TaskStatus,
 *     priority?: ?TaskPriority,
 *     assignedTo?: ?int,
 *     dueFrom?: ?\DateTimeImmutable,
 *     dueTo?: ?\DateTimeImmutable,
 *     search?: ?string,
 *     sort?: string,
 *     order?: string,
 *     page?: int,
 *     limit?: int
 * }
 */
final class TaskRepository extends ServiceEntityRepository
{
    private const SORTABLE_FIELDS = ['createdAt', 'dueDate', 'priority', 'title', 'status'];

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Task::class);
    }

    public function save(Task $task, bool $flush = true): void
    {
        $this->getEntityManager()->persist($task);
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(Task $task, bool $flush = true): void
    {
        $this->getEntityManager()->remove($task);
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * @phpstan-param TaskFilters $filters
     *
     * @return array{items: list<Task>, total: int}
     */
    public function paginate(array $filters): array
    {
        $page = max(1, (int) ($filters['page'] ?? 1));
        $limit = min(100, max(1, (int) ($filters['limit'] ?? 20)));

        $qb = $this->createQueryBuilder('t')
            ->leftJoin('t.assignedTo', 'a')->addSelect('a')
            ->leftJoin('t.createdBy', 'c')->addSelect('c')
            ->leftJoin('t.categories', 'cat')->addSelect('cat');

        $this->applyFiltersToQueryBuilder($qb, $filters);
        $this->applySortingToQueryBuilder($qb, $filters);

        $qb->setFirstResult(($page - 1) * $limit)->setMaxResults($limit);

        $items = $qb->getQuery()->getResult();

        $countQb = $this->createQueryBuilder('t')->select('COUNT(DISTINCT t.id)');
        $this->applyFiltersToQueryBuilder($countQb, $filters);
        $total = (int) $countQb->getQuery()->getSingleScalarResult();

        return ['items' => array_values($items), 'total' => $total];
    }

    /**
     * @return array{
     *     total: int,
     *     completed: int,
     *     pending: int,
     *     in_progress: int,
     *     cancelled: int,
     *     overdue: int,
     *     by_priority: array<string, int>
     * }
     */
    public function summarizeForDate(\DateTimeImmutable $date): array
    {
        $start = $date->setTime(0, 0);
        $end = $date->setTime(23, 59, 59);

        $qb = $this->createQueryBuilder('t')
            ->select('t.status AS status', 'COUNT(t.id) AS qty')
            ->where('t.createdAt BETWEEN :start AND :end')
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->groupBy('t.status');

        $rows = $qb->getQuery()->getArrayResult();

        $statuses = ['pending' => 0, 'in_progress' => 0, 'completed' => 0, 'cancelled' => 0];
        $total = 0;
        foreach ($rows as $row) {
            $key = $row['status'] instanceof TaskStatus ? $row['status']->value : (string) $row['status'];
            $qty = (int) $row['qty'];
            $statuses[$key] = $qty;
            $total += $qty;
        }

        $overdue = (int) $this->createQueryBuilder('t')
            ->select('COUNT(t.id)')
            ->where('t.status IN (:open)')
            ->andWhere('t.dueDate < :today')
            ->setParameter('open', [TaskStatus::Pending, TaskStatus::InProgress])
            ->setParameter('today', $start)
            ->getQuery()
            ->getSingleScalarResult();

        $priorityRows = $this->createQueryBuilder('t')
            ->select('t.priority AS priority', 'COUNT(t.id) AS qty')
            ->where('t.createdAt BETWEEN :start AND :end')
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->groupBy('t.priority')
            ->getQuery()
            ->getArrayResult();

        $byPriority = ['low' => 0, 'medium' => 0, 'high' => 0, 'critical' => 0];
        foreach ($priorityRows as $row) {
            $key = $row['priority'] instanceof TaskPriority ? $row['priority']->value : (string) $row['priority'];
            $byPriority[$key] = (int) $row['qty'];
        }

        return [
            'total' => $total,
            'completed' => $statuses['completed'],
            'pending' => $statuses['pending'],
            'in_progress' => $statuses['in_progress'],
            'cancelled' => $statuses['cancelled'],
            'overdue' => $overdue,
            'by_priority' => $byPriority,
        ];
    }

    /**
     * @phpstan-param TaskFilters $filters
     *
     * @return list<Task>
     */
    public function findForReport(array $filters): array
    {
        $qb = $this->createQueryBuilder('t')
            ->leftJoin('t.assignedTo', 'a')->addSelect('a')
            ->leftJoin('t.categories', 'cat')->addSelect('cat')
            ->orderBy('t.createdAt', 'DESC');

        $this->applyFiltersToQueryBuilder($qb, $filters);

        return array_values($qb->getQuery()->getResult());
    }

    /**
     * @phpstan-param TaskFilters $filters
     */
    private function applyFiltersToQueryBuilder(QueryBuilder $qb, array $filters): void
    {
        if (!empty($filters['status'])) {
            $qb->andWhere('t.status = :status')->setParameter('status', $filters['status']);
        }

        if (!empty($filters['priority'])) {
            $qb->andWhere('t.priority = :priority')->setParameter('priority', $filters['priority']);
        }

        if (!empty($filters['assignedTo'])) {
            $qb->andWhere('IDENTITY(t.assignedTo) = :assignee')->setParameter('assignee', $filters['assignedTo']);
        }

        if (!empty($filters['dueFrom'])) {
            $qb->andWhere('t.dueDate >= :dueFrom')->setParameter('dueFrom', $filters['dueFrom']);
        }

        if (!empty($filters['dueTo'])) {
            $qb->andWhere('t.dueDate <= :dueTo')->setParameter('dueTo', $filters['dueTo']);
        }

        if (!empty($filters['search'])) {
            $qb->andWhere('(t.title LIKE :term OR t.description LIKE :term)')
                ->setParameter('term', '%'.$filters['search'].'%');
        }
    }

    /**
     * @phpstan-param TaskFilters $filters
     */
    private function applySortingToQueryBuilder(QueryBuilder $qb, array $filters): void
    {
        $sort = $filters['sort'] ?? 'createdAt';
        if (!\in_array($sort, self::SORTABLE_FIELDS, true)) {
            $sort = 'createdAt';
        }

        $order = strtoupper((string) ($filters['order'] ?? 'DESC'));
        if ($order !== 'ASC' && $order !== 'DESC') {
            $order = 'DESC';
        }

        $qb->orderBy('t.'.$sort, $order);
    }
}
