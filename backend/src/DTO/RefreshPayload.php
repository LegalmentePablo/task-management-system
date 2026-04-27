<?php

declare(strict_types=1);

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final class RefreshPayload
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Length(min: 32, max: 128)]
        #[Assert\Regex(pattern: '/^[A-Za-z0-9_\-]+$/', message: 'Invalid refresh token format.')]
        public readonly string $refreshToken = '',
    ) {
    }
}
