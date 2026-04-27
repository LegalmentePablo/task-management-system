<?php

declare(strict_types=1);

namespace App\Service\Security;

use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Stateless CSRF token issuer.
 *
 * The token is HMAC-SHA256(APP_SECRET, userIdentifier|nonce) and is bound to
 * the authenticated user. No session storage is required, which keeps the API
 * stateless while still satisfying the "form CSRF protection" requirement for
 * any state-changing endpoint reached from the SPA.
 */
final class CsrfTokenIssuer
{
    private const NONCE_BYTES = 16;

    public function __construct(private readonly string $appSecret)
    {
    }

    public function issue(UserInterface $user): string
    {
        $nonce = bin2hex(random_bytes(self::NONCE_BYTES));
        $signature = $this->sign($user->getUserIdentifier(), $nonce);

        return $nonce . '.' . $signature;
    }

    public function isValid(UserInterface $user, ?string $token): bool
    {
        if ($token === null || $token === '') {
            return false;
        }

        $parts = explode('.', $token, 2);
        if (\count($parts) !== 2) {
            return false;
        }

        [$nonce, $signature] = $parts;
        if (!preg_match('/^[a-f0-9]{' . (self::NONCE_BYTES * 2) . '}$/', $nonce)) {
            return false;
        }

        $expected = $this->sign($user->getUserIdentifier(), $nonce);

        return hash_equals($expected, $signature);
    }

    private function sign(string $userIdentifier, string $nonce): string
    {
        return hash_hmac('sha256', $userIdentifier . '|' . $nonce, $this->appSecret);
    }
}
