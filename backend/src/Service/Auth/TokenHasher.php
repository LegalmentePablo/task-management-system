<?php

declare(strict_types=1);

namespace App\Service\Auth;

final class TokenHasher
{
    public function generate(): string
    {
        return rtrim(strtr(base64_encode(random_bytes(48)), '+/', '-_'), '=');
    }

    public function hash(string $rawToken): string
    {
        return hash('sha256', $rawToken);
    }
}
