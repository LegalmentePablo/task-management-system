<?php

declare(strict_types=1);

namespace App\Tests\Unit\EventSubscriber;

use App\EventSubscriber\RequestSanitizerSubscriber;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;

final class RequestSanitizerSubscriberTest extends TestCase
{
    public function testTraversalIsBlocked(): void
    {
        $event = $this->buildEvent('/api/tasks/../../../etc/passwd');
        (new RequestSanitizerSubscriber(new NullLogger()))->onRequest($event);

        $this->assertNotNull($event->getResponse());
        $this->assertSame(400, $event->getResponse()->getStatusCode());
    }

    public function testNullByteIsBlocked(): void
    {
        $event = $this->buildEvent('/api/tasks/%00.json');
        (new RequestSanitizerSubscriber(new NullLogger()))->onRequest($event);

        $this->assertNotNull($event->getResponse());
    }

    public function testCleanPathPasses(): void
    {
        $event = $this->buildEvent('/api/tasks/42');
        (new RequestSanitizerSubscriber(new NullLogger()))->onRequest($event);

        $this->assertNull($event->getResponse());
    }

    private function buildEvent(string $uri): RequestEvent
    {
        $request = Request::create($uri);
        $request->server->set('REQUEST_URI', $uri);

        $kernel = $this->createMock(HttpKernelInterface::class);

        return new RequestEvent($kernel, $request, HttpKernelInterface::MAIN_REQUEST);
    }
}
