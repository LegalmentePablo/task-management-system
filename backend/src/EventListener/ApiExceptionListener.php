<?php

declare(strict_types=1);

namespace App\EventListener;

use App\Service\ApiResponder;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Exception\BadRequestException;
use Symfony\Component\HttpKernel\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Core\Exception\AuthenticationException;

#[AsEventListener(event: ExceptionEvent::class, priority: 10)]
final class ApiExceptionListener
{
    public function __construct(
        private readonly ApiResponder $responder,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function __invoke(ExceptionEvent $event): void
    {
        $request = $event->getRequest();
        if (!str_starts_with($request->getPathInfo(), '/api/')) {
            return;
        }

        $exception = $event->getThrowable();

        if ($exception instanceof BadRequestException) {
            $event->setResponse($this->responder->fail('bad_request', $exception->getMessage(), [], 400));

            return;
        }

        if ($exception instanceof AuthenticationException) {
            $event->setResponse($this->responder->fail('unauthenticated', 'Authentication required.', [], 401));

            return;
        }

        if ($exception instanceof AccessDeniedException) {
            $event->setResponse($this->responder->fail('forbidden', 'Access denied.', [], 403));

            return;
        }

        if ($exception instanceof HttpExceptionInterface) {
            $event->setResponse($this->responder->fail(
                'http_error',
                $exception->getMessage() !== '' ? $exception->getMessage() : 'Request failed.',
                [],
                $exception->getStatusCode(),
            ));

            return;
        }

        $this->logger->error('api.unhandled_exception', [
            'message' => $exception->getMessage(),
            'class' => $exception::class,
        ]);

        $event->setResponse($this->responder->fail(
            'internal_error',
            'An unexpected error occurred. Please contact support if the issue persists.',
            [],
            500,
        ));
    }
}
