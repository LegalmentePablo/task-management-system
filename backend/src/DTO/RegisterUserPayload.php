<?php

declare(strict_types=1);

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final class RegisterUserPayload
{
    public function __construct(
        #[Assert\NotBlank(message: 'Email is required.')]
        #[Assert\Email(message: 'A valid email is required.')]
        #[Assert\Length(max: 180)]
        public readonly string $email = '',

        #[Assert\NotBlank(message: 'Full name is required.')]
        #[Assert\Length(min: 2, max: 120)]
        #[Assert\Regex(pattern: "/^[\p{L} .'-]+$/u", message: 'Full name contains invalid characters.')]
        public readonly string $fullName = '',

        #[Assert\NotBlank(message: 'Password is required.')]
        #[Assert\Length(min: 10, max: 128, minMessage: 'Password must be at least 10 characters.')]
        #[Assert\Regex(pattern: '/[A-Z]/', message: 'Password needs at least one uppercase letter.')]
        #[Assert\Regex(pattern: '/[a-z]/', message: 'Password needs at least one lowercase letter.')]
        #[Assert\Regex(pattern: '/\d/', message: 'Password needs at least one digit.')]
        #[Assert\Regex(pattern: '/[^A-Za-z0-9]/', message: 'Password needs at least one special character.')]
        public readonly string $password = '',
    ) {
    }
}
