<?php

declare(strict_types=1);

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final class ResetPasswordPayload
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Length(min: 32, max: 128)]
        #[Assert\Regex(pattern: '/^[A-Za-z0-9_\-]+$/', message: 'Invalid reset token format.')]
        public readonly string $token = '',

        #[Assert\NotBlank]
        #[Assert\Length(min: 10, max: 128)]
        #[Assert\Regex(pattern: '/[A-Z]/', message: 'Password needs at least one uppercase letter.')]
        #[Assert\Regex(pattern: '/[a-z]/', message: 'Password needs at least one lowercase letter.')]
        #[Assert\Regex(pattern: '/\d/', message: 'Password needs at least one digit.')]
        #[Assert\Regex(pattern: '/[^A-Za-z0-9]/', message: 'Password needs at least one special character.')]
        public readonly string $password = '',
    ) {
    }
}
