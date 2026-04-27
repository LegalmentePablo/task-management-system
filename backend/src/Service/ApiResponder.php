<?php

declare(strict_types=1);

namespace App\Service;

use Symfony\Component\HttpFoundation\JsonResponse;

final class ApiResponder
{
    /**
     * @param mixed                 $data
     * @param array<string, mixed>  $meta
     */
    public function ok(mixed $data, array $meta = [], int $status = 200): JsonResponse
    {
        return new JsonResponse([
            'data' => $data,
            'meta' => $meta,
            'errors' => null,
        ], $status);
    }

    /**
     * @param array<int|string, string|array<int, string>> $errors
     */
    public function fail(string $code, string $message, array $errors = [], int $status = 400): JsonResponse
    {
        return new JsonResponse([
            'data' => null,
            'meta' => [],
            'errors' => [
                'code' => $code,
                'message' => $message,
                'fields' => $errors,
            ],
        ], $status);
    }
}
