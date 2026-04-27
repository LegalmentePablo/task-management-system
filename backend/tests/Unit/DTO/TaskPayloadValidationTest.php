<?php

declare(strict_types=1);

namespace App\Tests\Unit\DTO;

use App\DTO\TaskPayload;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Validation;

final class TaskPayloadValidationTest extends TestCase
{
    public function testRejectsInvalidStatus(): void
    {
        $validator = Validation::createValidatorBuilder()->enableAttributeMapping()->getValidator();
        $payload = new TaskPayload(title: 'Some title', status: 'archived', priority: 'high');

        $violations = $validator->validate($payload);

        $this->assertGreaterThan(0, $violations->count());
    }

    public function testAcceptsValidPayload(): void
    {
        $validator = Validation::createValidatorBuilder()->enableAttributeMapping()->getValidator();
        $payload = new TaskPayload(
            title: 'Valid task',
            description: 'Description',
            status: 'pending',
            priority: 'high',
            dueDate: '2026-05-01',
            assignedToId: '1',
            categoryIds: [1, 2],
        );

        $violations = $validator->validate($payload);

        $this->assertSame(0, $violations->count());
    }
}
