<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\DailyReport;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<DailyReport>
 */
final class DailyReportRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, DailyReport::class);
    }

    public function findByDate(\DateTimeImmutable $date): ?DailyReport
    {
        return $this->findOneBy(['reportDate' => $date->setTime(0, 0)]);
    }

    public function save(DailyReport $report, bool $flush = true): void
    {
        $this->getEntityManager()->persist($report);
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function replace(DailyReport $report, bool $flush = true): void
    {
        $existing = $this->findByDate($report->getReportDate());
        if ($existing !== null) {
            $this->getEntityManager()->remove($existing);
            $this->getEntityManager()->flush();
        }

        $this->save($report, $flush);
    }
}
