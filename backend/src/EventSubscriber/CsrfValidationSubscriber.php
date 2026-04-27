<?php

declare(strict_types=1);

namespace App\EventSubscriber;

use App\Service\ApiResponder;
use App\Service\Security\CsrfTokenIssuer;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Enforces CSRF on every state-changing API call.
 *
 * Runs on kernel.controller (after the JWT firewall has resolved the user).
 * Mutating verbs under /api MUST carry a valid X-CSRF-Token header bound to
 * the authenticated user, except for the public auth endpoints whitelisted
 * below (login, register, refresh, forgot/reset-password, logout).
 */
final class CsrfValidationSubscriber implements EventSubscriberInterface
{
    private const SAFE_METHODS = ['GET', 'HEAD', 'OPTIONS'];

    /** @var list<string> */
    private const PUBLIC_PATHS = [
        '/api/auth/login',
        '/api/auth/register',
        '/api/auth/refresh',
        '/api/auth/logout',
        '/api/auth/forgot-password',
        '/api/auth/reset-password',
    ];

    private bool $blocked = false;

    public function __construct(
        private readonly CsrfTokenIssuer $issuer,
        private readonly Security $security,
        private readonly ApiResponder $responder,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::CONTROLLER => ['onController', 0],
            KernelEvents::RESPONSE => ['onResponse', 0],
        ];
    }

    public function onController(ControllerEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        $path = $request->getPathInfo();

        if (!str_starts_with($path, '/api/')) {
            return;
        }

        if (\in_array($request->getMethod(), self::SAFE_METHODS, true)) {
            return;
        }

        if (\in_array($path, self::PUBLIC_PATHS, true)) {
            return;
        }

        $user = $this->security->getUser();
        if ($user === null) {
            return;
        }

        $token = $request->headers->get('X-CSRF-Token');
        if (!$this->issuer->isValid($user, $token)) {
            $this->blocked = true;
            $event->setController(fn () => $this->responder->fail(
                'csrf_invalid',
                'Missing or invalid CSRF token. Fetch one at GET /api/csrf-token.',
                [],
                403,
            ));
        }
    }

    public function onResponse(ResponseEvent $event): void
    {
        if (!$event->isMainRequest() || !$this->blocked) {
            return;
        }

        $this->blocked = false;
        $event->getResponse()->headers->set('Vary', 'X-CSRF-Token');
    }
}
