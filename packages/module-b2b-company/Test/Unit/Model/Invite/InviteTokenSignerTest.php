<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Test\Unit\Model\Invite;

use MageOS\B2BCompany\Model\Invite\InviteTokenSigner;
use PHPUnit\Framework\TestCase;

class InviteTokenSignerTest extends TestCase
{
    private const SECRET = 'unit-test-crypt-key';

    private InviteTokenSigner $signer;

    protected function setUp(): void
    {
        $this->signer = new InviteTokenSigner(self::SECRET);
    }

    public function testItProducesADeterministicSha256HmacToken(): void
    {
        $parts = [42, 5, 'buyer@acme.test', '2026-12-10 12:00:00'];

        $token = $this->signer->sign($parts);

        self::assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $token);
        self::assertSame($token, $this->signer->sign($parts), 'same parts => same token');
    }

    public function testItVerifiesAMatchingToken(): void
    {
        $parts = [42, 5, 'buyer@acme.test', '2026-12-10 12:00:00'];

        self::assertTrue($this->signer->verify($parts, $this->signer->sign($parts)));
    }

    public function testItRejectsATamperedPayload(): void
    {
        $parts = [42, 5, 'buyer@acme.test', '2026-12-10 12:00:00'];
        $token = $this->signer->sign($parts);

        $tampered = [42, 5, 'attacker@evil.test', '2026-12-10 12:00:00'];

        self::assertFalse($this->signer->verify($tampered, $token));
    }

    public function testItRejectsATokenMintedWithAnotherSecret(): void
    {
        $parts = [42, 5, 'buyer@acme.test', '2026-12-10 12:00:00'];
        $foreignToken = (new InviteTokenSigner('a-different-key'))->sign($parts);

        self::assertFalse($this->signer->verify($parts, $foreignToken));
    }

    public function testADifferentTrailingNonceProducesADifferentToken(): void
    {
        // The manager appends a fresh per-issue nonce as the last part; a changed
        // nonce must rotate the link even when every other part is identical (e.g.
        // a resend within the same second, where invited_at has not changed).
        $base = [42, 5, 'buyer@acme.test', '2026-12-10 12:00:00'];

        $first = $this->signer->sign([...$base, 'nonce-one']);
        $second = $this->signer->sign([...$base, 'nonce-two']);

        self::assertNotSame($first, $second);
        self::assertFalse($this->signer->verify([...$base, 'nonce-one'], $second));
    }
}
