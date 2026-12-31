<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompanyRoles\Test\Unit\Model;

use MageOS\B2BCompany\Api\Data\CompanyMemberInterface;
use MageOS\B2BCompany\Model\ActiveMemberRole;
use MageOS\B2BCompany\Model\BaseRolePermissions;
use MageOS\B2BCompanyRoles\Api\CompanyRoleRepositoryInterface;
use MageOS\B2BCompanyRoles\Api\Data\CompanyRoleInterface;
use MageOS\B2BCompanyRoles\Model\MemberPermissions;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;

class MemberPermissionsTest extends TestCase
{
    private ActiveMemberRole&Stub $activeMemberRole;
    private CompanyRoleRepositoryInterface&MockObject $roleRepository;
    private MemberPermissions $resolver;

    protected function setUp(): void
    {
        $this->activeMemberRole = $this->createStub(ActiveMemberRole::class);
        $this->roleRepository = $this->createMock(CompanyRoleRepositoryInterface::class);

        $this->resolver = new MemberPermissions(
            $this->activeMemberRole,
            new BaseRolePermissions(),
            $this->roleRepository
        );
    }

    public function testAdminHoldsEveryCapabilityWithoutARoleLookup(): void
    {
        $this->activeMemberRole->method('forCustomer')->willReturn(CompanyMemberInterface::ROLE_ADMIN);
        // A base code is answered built-in: a company role row never overrides it.
        $this->roleRepository->expects(self::never())->method('getByCode');

        self::assertTrue($this->resolver->isAllowed(42, 7, null, 'manage_roles'));
    }

    public function testBuyerHoldsNoManagementCapabilityWithoutARoleLookup(): void
    {
        $this->activeMemberRole->method('forCustomer')->willReturn(CompanyMemberInterface::ROLE_BUYER);
        $this->roleRepository->expects(self::never())->method('getByCode');

        self::assertFalse($this->resolver->isAllowed(42, 7, null, 'manage_purchasing'));
    }

    public function testACustomRoleGrantsATokenItHolds(): void
    {
        $this->activeMemberRole->method('forCustomer')->willReturn('approver');
        $this->roleRepository->expects(self::once())->method('getByCode')
            ->with(7, 'approver')->willReturn($this->roleWith(['approve_order', 'manage_purchasing']));

        self::assertTrue($this->resolver->isAllowed(42, 7, null, 'manage_purchasing'));
    }

    public function testACustomRoleDeniesATokenItLacks(): void
    {
        $this->activeMemberRole->method('forCustomer')->willReturn('approver');
        $this->roleRepository->expects(self::once())->method('getByCode')->willReturn($this->roleWith(['approve_order']));

        self::assertFalse($this->resolver->isAllowed(42, 7, null, 'manage_purchasing'));
    }

    public function testItDeniesWhenNoRoleIsDefinedForACustomCode(): void
    {
        $this->activeMemberRole->method('forCustomer')->willReturn('approver');
        $this->roleRepository->expects(self::once())->method('getByCode')->willReturn(null);

        self::assertFalse($this->resolver->isAllowed(42, 7, null, 'manage_purchasing'));
    }

    public function testItDeniesWhenThereIsNoActiveMembership(): void
    {
        $this->activeMemberRole->method('forCustomer')->willReturn(null);
        $this->roleRepository->expects(self::never())->method('getByCode');

        self::assertFalse($this->resolver->isAllowed(42, 7, null, 'manage_purchasing'));
    }

    /**
     * @param string[] $resources
     */
    private function roleWith(array $resources): CompanyRoleInterface&Stub
    {
        $role = $this->createStub(CompanyRoleInterface::class);
        $role->method('getResources')->willReturn($resources);

        return $role;
    }
}
