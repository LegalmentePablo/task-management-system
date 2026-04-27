<?php

declare(strict_types=1);

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final class CategoryPayload
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Length(min: 2, max: 80)]
        public readonly string $name = '',

        #[Assert\NotBlank]
        #[Assert\Length(min: 2, max: 96)]
        #[Assert\Regex(pattern: '/^[a-z0-9]+(?:-[a-z0-9]+)*$/', message: 'Slug must be lowercase, hyphenated.')]
        public readonly string $slug = '',

        #[Assert\NotBlank]
        #[Assert\Regex(pattern: '/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/', message: 'Color must be a hex code.')]
        public readonly string $color = '#6366f1',
    ) {
    }
}
