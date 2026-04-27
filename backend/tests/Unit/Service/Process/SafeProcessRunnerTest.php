<?php

declare(strict_types=1);

namespace App\Tests\Unit\Service\Process;

use App\Service\Process\SafeProcessRunner;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

final class SafeProcessRunnerTest extends TestCase
{
    public function testRejectsBinaryOutsideWhitelist(): void
    {
        $runner = new SafeProcessRunner(new NullLogger());
        $this->expectException(\LogicException::class);
        $runner->run(['curl', 'https://example.com']);
    }

    public function testRejectsArgumentWithShellMetacharacters(): void
    {
        $runner = new SafeProcessRunner(new NullLogger());
        $this->expectException(\InvalidArgumentException::class);
        $runner->run(['php', '--version; rm -rf /']);
    }

    public function testEmptyArgumentRejected(): void
    {
        $runner = new SafeProcessRunner(new NullLogger());
        $this->expectException(\InvalidArgumentException::class);
        $runner->run(['php', '']);
    }
}
