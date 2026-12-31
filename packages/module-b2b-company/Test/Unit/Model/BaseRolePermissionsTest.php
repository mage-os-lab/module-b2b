<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Test\Unit\Model;

use MageOS\B2BCompany\Api\Data\CompanyMemberInterface;
use MageOS\B2BCompany\Model\BaseRolePermissions;
use PHPUnit\Framework\TestCase;

class BaseRolePermissionsTest extends TestCase
{
    private BaseRolePermissions $policy;

    protected function setUp(): void
    {
        $this->policy = new BaseRolePermissions();
    }

    public function testAdminAndBuyerAreBaseCodes(): void
    {
        self::assertTrue($this->policy->appliesTo(CompanyMemberInterface::ROLE_ADMIN));
        self::assertTrue($this->policy->appliesTo(CompanyMemberInterface::ROLE_BUYER));
    }

    public function testACustomCodeIsNotABaseCode(): void
    {
        self::assertFalse($this->policy->appliesTo('approver'));
    }

    public function testAdminHoldsEverythingAndBuyerNothing(): void
    {
        self::assertTrue($this->policy->isAllowed(CompanyMemberInterface::ROLE_ADMIN));
        self::assertFalse($this->policy->isAllowed(CompanyMemberInterface::ROLE_BUYER));
    }
}
