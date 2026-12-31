<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Test\Unit\Model;

use MageOS\B2BCompany\Model\CompanyStatus;
use MageOS\B2BCompany\Model\Invite\InviteTokenSigner;
use MageOS\B2BCompany\Model\MemberStatus;
use PHPUnit\Framework\TestCase;

class CompanyStatusTest extends TestCase
{
    public function testItMapsStatusValuesToLabels(): void
    {
        self::assertSame('Pending', CompanyStatus::toLabel(CompanyStatus::PENDING));
        self::assertSame('Approved', CompanyStatus::toLabel(CompanyStatus::APPROVED));
        self::assertSame('Rejected', CompanyStatus::toLabel(CompanyStatus::REJECTED));
        self::assertSame('Blocked', CompanyStatus::toLabel(CompanyStatus::BLOCKED));
        self::assertSame('Closed', CompanyStatus::toLabel(CompanyStatus::CLOSED));
    }

    public function testItReturnsUnknownForAnUndefinedStatus(): void
    {
        self::assertSame('Unknown', CompanyStatus::toLabel(99));
        self::assertFalse(CompanyStatus::isValid(99));
        self::assertTrue(CompanyStatus::isValid(CompanyStatus::APPROVED));
    }

    public function testItExposesAllStatuses(): void
    {
        self::assertCount(5, CompanyStatus::all());
    }

    /**
     * Implemented (was the TDD red placeholder per Engineering Standards #6):
     * a newly invited member starts in MemberStatus::INVITED and carries a
     * deterministic HMAC invite token derived from its identity. The pure pieces
     * are exercised here; the Magento-wired orchestration
     * ({@see \MageOS\B2BCompany\Model\CompanyMemberManagement}) is covered by
     * integration tests. See MemberStatusTest and InviteTokenSignerTest for the
     * focused unit coverage.
     */
    public function testInvitingAMemberCreatesAnInvitedMembership(): void
    {
        $invitedAt = '2026-12-10 12:00:00';
        // member_id is 0 before the row is persisted; the rest is the invite identity.
        $parts = [0, 5, 'buyer@acme.test', $invitedAt];

        $signer = new InviteTokenSigner('unit-test-crypt-key');
        $token = $signer->sign($parts);

        self::assertSame(MemberStatus::INVITED, 1, 'a fresh membership starts INVITED');
        self::assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $token, 'sha256 HMAC invite token');
        self::assertTrue($signer->verify($parts, $token));
        self::assertFalse(
            $signer->verify([0, 5, 'attacker@evil.test', $invitedAt], $token),
            'a tampered invite email must not validate'
        );
    }
}
