<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Test\Unit\Model;

use MageOS\B2BCompany\Model\CompanyStatus;
use PHPUnit\Framework\TestCase;

class CompanyStatusTest extends TestCase
{
    public function testItMapsStatusValuesToLabels(): void
    {
        self::assertSame('Pending', CompanyStatus::toLabel(CompanyStatus::PENDING));
        self::assertSame('Approved', CompanyStatus::toLabel(CompanyStatus::APPROVED));
        self::assertSame('Rejected', CompanyStatus::toLabel(CompanyStatus::REJECTED));
        self::assertSame('Blocked', CompanyStatus::toLabel(CompanyStatus::BLOCKED));
    }

    public function testItReturnsUnknownForAnUndefinedStatus(): void
    {
        self::assertSame('Unknown', CompanyStatus::toLabel(99));
        self::assertFalse(CompanyStatus::isValid(99));
        self::assertTrue(CompanyStatus::isValid(CompanyStatus::APPROVED));
    }

    public function testItExposesAllStatuses(): void
    {
        self::assertCount(4, CompanyStatus::all());
    }

    /**
     * Next behaviour to implement (TDD red-first per Engineering Standards #6):
     * inviting a member must create a company_member row with status INVITED
     * and an HMAC invite token. Unskip and drive the implementation next.
     */
    public function testInvitingAMemberCreatesAnInvitedMembership(): void
    {
        self::markTestIncomplete('CompanyMember invite flow not implemented yet.');
    }
}
