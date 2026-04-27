<?php

declare(strict_types=1);

namespace App\EventSubscriber;

use App\Service\ApiResponder;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\RateLimiter\RateLimiterFactory;

final class RateLimiterSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly RateLimiterFactory $loginLimiter,
        private readonly RateLimiterFactory $passwordResetLimiter,
        private readonly RateLimiterFactory $apiLimiter,
        private readonly ApiResponder $responder,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::REQUEST => ['onRequest', 16]];
    }

    public function onRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        $path = $request->getPathInfo();

        $key = $request->getClientIp() ?? 'anonymous';

        $factory = match (true) {
            $path === '/api/auth/login' => $this->loginLimiter,
            \in_array($path, ['/api/auth/forgot-password', '/api/auth/reset-password'], true) => $this->passwordResetLimiter,
            str_starts_with($path, '/api/') => $this->apiLimiter,
            default => null,
        };

        if ($factory === null) {
            return;
        }

        $limiter = $factory->create($key);
        $consumption = $limiter->consume();
        if (!$consumption->isAccepted()) {
            $event->setResponse(
                $this->responder->fail('rate_limited', 'Too many requests. Please retry later.', [], 429),
            );
        }
    }
}
