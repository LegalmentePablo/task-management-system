<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Entity\User;
use App\Service\ApiResponder;
use App\Service\Security\CsrfTokenIssuer;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/csrf-token')]
final class CsrfController extends AbstractController
{
    public function __construct(
        private readonly CsrfTokenIssuer $issuer,
        private readonly ApiResponder $responder,
    ) {
    }

    #[Route('', methods: ['GET'])]
    public function token(): JsonResponse
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            return $this->responder->fail('unauthenticated', 'Authentication required.', [], 401);
        }

        return $this->responder->ok([
            'csrf_token' => $this->issuer->issue($user),
            'header' => 'X-CSRF-Token',
        ]);
    }
}
