<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\Task;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * @extends Voter<string, Task>
 */
final class TaskVoter extends Voter
{
    public const VIEW = 'TASK_VIEW';
    public const EDIT = 'TASK_EDIT';
    public const DELETE = 'TASK_DELETE';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return \in_array($attribute, [self::VIEW, self::EDIT, self::DELETE], true) && $subject instanceof Task;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User) {
            return false;
        }

        if (\in_array('ROLE_ADMIN', $user->getRoles(), true)) {
            return true;
        }

        if (!$subject instanceof Task) {
            return false;
        }

        return match ($attribute) {
            self::VIEW => $this->isOwnerOrAssignee($subject, $user),
            self::EDIT => $this->isOwnerOrAssignee($subject, $user),
            self::DELETE => $subject->getCreatedBy()->getId() === $user->getId(),
            default => false,
        };
    }

    private function isOwnerOrAssignee(Task $task, User $user): bool
    {
        $creatorId = $task->getCreatedBy()->getId();
        $assigneeId = $task->getAssignedTo()?->getId();
        $userId = $user->getId();

        return $creatorId === $userId || $assigneeId === $userId;
    }
}
