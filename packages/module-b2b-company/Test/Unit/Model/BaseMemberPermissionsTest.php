<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Test\Unit\Model;

use MageOS\B2BCompany\Api\Data\CompanyMemberInterface;
use MageOS\B2BCompany\Model\ActiveMemberRole;
use MageOS\B2BCompany\Model\BaseMemberPermissions;
use MageOS\B2BCompany\Model\BaseRolePermissions;
use PHPUnit\Framework\TestCase;

class BaseMemberPermissionsTest extends TestCase
{
    public function testAdminHoldsEveryCapability(): void
    {
        $resolver = $this->resolver(CompanyMemberInterface::ROLE_ADMIN);

        self::assertTrue($resolver->isAllowed(42, 7, null, 'manage_roles'));
        self::assertTrue($resolver->isAllowed(42, 7, 5, 'anything'));
    }

    public function testBuyerHoldsNoManagementCapability(): void
    {
        self::assertFalse($this->resolver(CompanyMemberInterface::ROLE_BUYER)->isAllowed(42, 7, null, 'manage_roles'));
    }

    public function testANonMemberIsDenied(): void
    {
        self::assertFalse($this->resolver(null)->isAllowed(42, 7, null, 'manage_roles'));
    }

    public function testACustomCodeIsDeniedWithoutTheRolesModule(): void
    {
        // Core does not understand custom codes; the roles module resolves those.
        self::assertFalse($this->resolver('approver')->isAllowed(42, 7, null, 'approve_order'));
    }

    private function resolver(?string $roleCode): BaseMemberPermissions
    {
        $activeMemberRole = $this->createStub(ActiveMemberRole::class);
        $activeMemberRole->method('forCustomer')->willReturn($roleCode);

        return new BaseMemberPermissions($activeMemberRole, new BaseRolePermissions());
    }
}
