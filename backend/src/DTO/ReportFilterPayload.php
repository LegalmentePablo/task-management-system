<?php

declare(strict_types=1);

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final class ReportFilterPayload
{
    public function __construct(
        #[Assert\Regex(pattern: '/^\d{4}-\d{2}-\d{2}$/')]
        public readonly ?string $from = null,

        #[Assert\Regex(pattern: '/^\d{4}-\d{2}-\d{2}$/')]
        public readonly ?string $to = null,

        #[Assert\Regex(pattern: '/^(pending|in_progress|completed|cancelled)$/')]
        public readonly ?string $status = null,

        #[Assert\Regex(pattern: '/^(low|medium|high|critical)$/')]
        public readonly ?string $priority = null,

        #[Assert\Regex(pattern: '/^[1-9]\d{0,18}$/')]
        public readonly ?string $user = null,

        #[Assert\Choice(['json', 'csv', 'pdf'])]
        public readonly string $format = 'json',
    ) {
    }
}
