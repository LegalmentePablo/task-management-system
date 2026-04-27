<?php

declare(strict_types=1);

namespace App\Tests\Unit\Service\Security;

use App\Entity\User;
use App\Service\Security\CsrfTokenIssuer;
use PHPUnit\Framework\TestCase;

final class CsrfTokenIssuerTest extends TestCase
{
    private const SECRET = 'unit-test-secret';

    public function testIssuesAndValidatesTokenForSameUser(): void
    {
        $issuer = new CsrfTokenIssuer(self::SECRET);
        $user = $this->buildUser('alice@example.com');

        $token = $issuer->issue($user);

        self::assertMatchesRegularExpression('/^[a-f0-9]{32}\.[a-f0-9]{64}$/', $token);
        self::assertTrue($issuer->isValid($user, $token));
    }

    public function testRejectsTokenIssuedForAnotherUser(): void
    {
        $issuer = new CsrfTokenIssuer(self::SECRET);
        $alice = $this->buildUser('alice@example.com');
        $bob = $this->buildUser('bob@example.com');

        $token = $issuer->issue($alice);

        self::assertFalse($issuer->isValid($bob, $token));
    }

    public function testRejectsTaperedTokens(): void
    {
        $issuer = new CsrfTokenIssuer(self::SECRET);
        $user = $this->buildUser('alice@example.com');
        $token = $issuer->issue($user);

        [$nonce, $sig] = explode('.', $token);
        $flipped = $nonce . '.' . str_repeat('0', \strlen($sig));

        self::assertFalse($issuer->isValid($user, $flipped));
    }

    public function testRejectsMalformedInputs(): void
    {
        $issuer = new CsrfTokenIssuer(self::SECRET);
        $user = $this->buildUser('alice@example.com');

        self::assertFalse($issuer->isValid($user, null));
        self::assertFalse($issuer->isValid($user, ''));
        self::assertFalse($issuer->isValid($user, 'no-dot-here'));
        self::assertFalse($issuer->isValid($user, 'zz.aa'));
    }

    public function testRejectsTokenSignedWithDifferentSecret(): void
    {
        $minted = (new CsrfTokenIssuer('secret-A'))->issue($this->buildUser('alice@example.com'));
        $verifier = new CsrfTokenIssuer('secret-B');

        self::assertFalse($verifier->isValid($this->buildUser('alice@example.com'), $minted));
    }

    private function buildUser(string $email): User
    {
        $user = new User();
        $user->setEmail($email);
        $user->setFullName('Test User');
        $user->setRoles(['ROLE_USER']);
        $user->setPasswordHash('placeholder');

        return $user;
    }
}
