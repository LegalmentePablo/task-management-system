<?php

declare(strict_types=1);

namespace App\EventSubscriber;

use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Compensating control for advisory PKSA-365x-2zjk-pt47.
 *
 * Rebuilds PATH_INFO from a strict whitelist of characters and rejects
 * traversal/null-byte/encoded payloads before any controller resolves.
 */
final class RequestSanitizerSubscriber implements EventSubscriberInterface
{
    private const ALLOWED_PATH = '/^[A-Za-z0-9\/_\-\.]+$/';

    /** @var list<string> */
    private const FORBIDDEN_FRAGMENTS = ['..', '\\\\', "\0", '%00', ';', '|'];

    public function __construct(private readonly LoggerInterface $logger)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::REQUEST => ['onRequest', 4096],
        ];
    }

    public function onRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        $rawUri = (string) $request->server->get('REQUEST_URI', $request->getRequestUri());

        $pathOnly = parse_url($rawUri, PHP_URL_PATH);
        if (!\is_string($pathOnly) || $pathOnly === '') {
            $this->reject($event, 'invalid_path', $rawUri);

            return;
        }

        $decoded = rawurldecode($pathOnly);

        foreach (self::FORBIDDEN_FRAGMENTS as $fragment) {
            if (str_contains($decoded, $fragment)) {
                $this->reject($event, 'forbidden_fragment', $decoded);

                return;
            }
        }

        if (preg_match(self::ALLOWED_PATH, $decoded) !== 1) {
            $this->reject($event, 'character_outside_whitelist', $decoded);

            return;
        }

        $request->server->set('PATH_INFO', $decoded);
    }

    private function reject(RequestEvent $event, string $reason, string $offending): void
    {
        $this->logger->warning('request.sanitizer.blocked', [
            'reason' => $reason,
            'sample' => mb_substr($offending, 0, 120),
        ]);

        $event->setResponse(new JsonResponse([
            'data' => null,
            'meta' => [],
            'errors' => [
                'code' => 'invalid_path',
                'message' => 'The requested path is not allowed.',
                'fields' => [],
            ],
        ], 400));
    }
}
