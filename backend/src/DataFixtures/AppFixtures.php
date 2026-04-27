<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\Category;
use App\Entity\Task;
use App\Entity\TaskPriority;
use App\Entity\TaskStatus;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class AppFixtures extends Fixture
{
    public function __construct(private readonly UserPasswordHasherInterface $passwordHasher)
    {
    }

    public function load(ObjectManager $manager): void
    {
        $admin = (new User())
            ->setEmail('admin@example.com')
            ->setFullName('System Administrator')
            ->setRoles(['ROLE_ADMIN', 'ROLE_USER'])
            ->setActive(true);
        $admin->setPasswordHash($this->passwordHasher->hashPassword($admin, 'Admin123!'));

        $user = (new User())
            ->setEmail('user@example.com')
            ->setFullName('Default User')
            ->setRoles(['ROLE_USER'])
            ->setActive(true);
        $user->setPasswordHash($this->passwordHasher->hashPassword($user, 'User123!'));

        $manager->persist($admin);
        $manager->persist($user);

        $categoryNames = [
            ['Backend', 'backend', '#0ea5e9'],
            ['Frontend', 'frontend', '#22c55e'],
            ['Documentation', 'documentation', '#a855f7'],
            ['Bugfix', 'bugfix', '#ef4444'],
            ['Research', 'research', '#f59e0b'],
        ];

        $categories = [];
        foreach ($categoryNames as [$name, $slug, $color]) {
            $cat = (new Category())->setName($name)->setSlug($slug)->setColor($color);
            $manager->persist($cat);
            $categories[$slug] = $cat;
        }

        $samples = [
            ['Configure JWT key rotation',    'Define rotation policy for the RS256 signing keys and document the procedure.', TaskStatus::InProgress, TaskPriority::High,    '+15 days', $admin, ['backend']],
            ['Fix overdue badge color',       'The overdue indicator on the kanban card uses the warning color instead of error.', TaskStatus::Pending, TaskPriority::Medium, '+7 days', $user, ['frontend']],
            ['Write API integration tests',   'Cover task CRUD and refresh token rotation under PHPUnit.',                          TaskStatus::Pending, TaskPriority::High,    '+20 days', $admin, ['backend', 'bugfix']],
            ['Update onboarding doc',         'Add the OpenSSL fallback path for Windows users running XAMPP.',                     TaskStatus::Completed, TaskPriority::Low,   '-5 days', $user, ['documentation']],
            ['Investigate slow report query', 'Profile the daily report aggregation, attach EXPLAIN output.',                       TaskStatus::InProgress, TaskPriority::Critical, '+5 days', $admin, ['backend', 'research']],
            ['Translate UI strings',          'Spanish strings for the reports module are missing.',                                TaskStatus::Pending, TaskPriority::Low,    '+30 days', $user, ['frontend', 'documentation']],
        ];

        foreach ($samples as [$title, $description, $status, $priority, $dueOffset, $assignee, $tagSlugs]) {
            $task = new Task();
            $task->setTitle($title)
                ->setDescription($description)
                ->setStatus($status)
                ->setPriority($priority)
                ->setDueDate(new \DateTimeImmutable($dueOffset))
                ->setCreatedBy($admin)
                ->setAssignedTo($assignee);

            foreach ($tagSlugs as $slug) {
                $task->addCategory($categories[$slug]);
            }

            $manager->persist($task);
        }

        $manager->flush();
    }
}
