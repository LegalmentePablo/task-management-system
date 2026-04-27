<?php

declare(strict_types=1);

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final class RoleUpdatePayload
{
    /**
     * @param list<string> $roles
     */
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\All([
            new Assert\Choice(['ROLE_USER', 'ROLE_ADMIN'], message: 'Unsupported role.'),
        ])]
        public readonly array $roles = ['ROLE_USER'],
    ) {
    }
}
