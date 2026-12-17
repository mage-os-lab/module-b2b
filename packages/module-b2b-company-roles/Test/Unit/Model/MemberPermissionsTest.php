<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompanyRoles\Test\Unit\Model;

use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Api\SearchResultsInterface;
use MageOS\B2BCompany\Api\CompanyMemberRepositoryInterface;
use MageOS\B2BCompany\Api\Data\CompanyMemberInterface;
use MageOS\B2BCompanyRoles\Api\CompanyRoleRepositoryInterface;
use MageOS\B2BCompanyRoles\Api\Data\CompanyRoleInterface;
use MageOS\B2BCompanyRoles\Model\MemberPermissions;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;

class MemberPermissionsTest extends TestCase
{
    private CompanyMemberRepositoryInterface&Stub $memberRepository;
    private CompanyRoleRepositoryInterface&MockObject $roleRepository;
    private MemberPermissions $resolver;

    protected function setUp(): void
    {
        $this->memberRepository = $this->createStub(CompanyMemberRepositoryInterface::class);
        $this->roleRepository = $this->createMock(CompanyRoleRepositoryInterface::class);

        $searchCriteriaBuilder = $this->createStub(SearchCriteriaBuilder::class);
        $searchCriteriaBuilder->method('addFilter')->willReturnSelf();
        $searchCriteriaBuilder->method('create')->willReturn($this->createStub(SearchCriteriaInterface::class));

        $this->resolver = new MemberPermissions(
            $this->memberRepository,
            $searchCriteriaBuilder,
            $this->roleRepository
        );
    }

    public function testItGrantsWhenTheMembersRoleHoldsTheToken(): void
    {
        $this->memberRepository->method('getList')->willReturn($this->membersWithRole('buyer'));
        $this->roleRepository->expects(self::once())->method('getByCode')
            ->with(7, 'buyer')->willReturn($this->roleWith(['place_order', 'manage_purchasing']));

        self::assertTrue($this->resolver->isAllowed(42, 7, 'manage_purchasing'));
    }

    public function testItDeniesWhenTheRoleDoesNotHoldTheToken(): void
    {
        $this->memberRepository->method('getList')->willReturn($this->membersWithRole('buyer'));
        $this->roleRepository->expects(self::once())->method('getByCode')
            ->willReturn($this->roleWith(['place_order']));

        self::assertFalse($this->resolver->isAllowed(42, 7, 'manage_purchasing'));
    }

    public function testItDeniesWhenThereIsNoActiveMembership(): void
    {
        $this->memberRepository->method('getList')->willReturn($this->members([]));
        // No membership -> the role is never looked up.
        $this->roleRepository->expects(self::never())->method('getByCode');

        self::assertFalse($this->resolver->isAllowed(42, 7, 'manage_purchasing'));
    }

    public function testItDeniesWhenNoRoleIsDefinedForTheCode(): void
    {
        $this->memberRepository->method('getList')->willReturn($this->membersWithRole('custom'));
        $this->roleRepository->expects(self::once())->method('getByCode')->willReturn(null);

        self::assertFalse($this->resolver->isAllowed(42, 7, 'manage_purchasing'));
    }

    private function membersWithRole(string $roleCode): SearchResultsInterface&Stub
    {
        $member = $this->createStub(CompanyMemberInterface::class);
        $member->method('getRoleCode')->willReturn($roleCode);

        return $this->members([$member]);
    }

    /**
     * @param array<int, CompanyMemberInterface> $items
     */
    private function members(array $items): SearchResultsInterface&Stub
    {
        $results = $this->createStub(SearchResultsInterface::class);
        $results->method('getItems')->willReturn($items);

        return $results;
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
