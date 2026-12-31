<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Test\Unit\Model;

use Magento\Framework\Api\SearchCriteria;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Api\SearchResultsInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use MageOS\B2BCompany\Api\CompanyMemberRepositoryInterface;
use MageOS\B2BCompany\Api\CompanyRepositoryInterface;
use MageOS\B2BCompany\Api\CompanyUnitRepositoryInterface;
use MageOS\B2BCompany\Api\Data\CompanyInterface;
use MageOS\B2BCompany\Api\Data\CompanyMemberInterface;
use MageOS\B2BCompany\Api\Data\CompanyUnitInterface;
use MageOS\B2BCompany\Model\CompanyManagement;
use MageOS\B2BCompany\Model\CompanyStatus;
use MageOS\B2BCompany\Model\MemberStatus;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;

class CompanyManagementTest extends TestCase
{
    private CompanyRepositoryInterface&MockObject $companyRepository;
    private CompanyMemberRepositoryInterface&MockObject $memberRepository;
    private CompanyUnitRepositoryInterface&MockObject $unitRepository;
    private CompanyManagement $subject;

    protected function setUp(): void
    {
        $this->companyRepository = $this->createMock(CompanyRepositoryInterface::class);
        $this->memberRepository = $this->createMock(CompanyMemberRepositoryInterface::class);
        $this->unitRepository = $this->createMock(CompanyUnitRepositoryInterface::class);

        $scb = $this->createStub(SearchCriteriaBuilder::class);
        $scb->method('addFilter')->willReturnSelf();
        $scb->method('create')->willReturn($this->createStub(SearchCriteria::class));

        $this->subject = new CompanyManagement(
            $this->companyRepository,
            $this->memberRepository,
            $this->unitRepository,
            $scb
        );
    }

    public function testClosingMarksTheCompanyDisablesMembersAndDeactivatesNonDefaultUnits(): void
    {
        $company = $this->createMock(CompanyInterface::class);
        $company->method('getStatus')->willReturn(CompanyStatus::APPROVED);
        $company->expects(self::once())->method('setStatus')->with(CompanyStatus::CLOSED);
        $this->companyRepository->method('get')->with(5)->willReturn($company);
        $this->companyRepository->expects(self::once())->method('save')->with($company);

        $activeMember = $this->createMock(CompanyMemberInterface::class);
        $activeMember->method('getStatus')->willReturn(MemberStatus::ACTIVE);
        $activeMember->expects(self::once())->method('setStatus')->with(MemberStatus::DISABLED);
        $this->memberList($activeMember, $this->member(MemberStatus::DISABLED));
        $this->memberRepository->expects(self::once())->method('save')->with($activeMember);

        $plainUnit = $this->unit(active: true, default: false);
        $this->unitList($plainUnit, $this->unit(active: true, default: true), $this->unit(active: false, default: false));
        $this->unitRepository->expects(self::once())->method('deactivate')->with($plainUnit);

        self::assertSame($company, $this->subject->close(5));
    }

    public function testAnAlreadyClosedCompanyIsNotResavedButStillCascades(): void
    {
        $company = $this->createStub(CompanyInterface::class);
        $company->method('getStatus')->willReturn(CompanyStatus::CLOSED);
        $this->companyRepository->method('get')->willReturn($company);
        $this->companyRepository->expects(self::never())->method('save');

        $activeMember = $this->member(MemberStatus::ACTIVE);
        $this->memberList($activeMember);
        $this->memberRepository->expects(self::once())->method('save')->with($activeMember);
        $this->unitList();
        $this->unitRepository->expects(self::never())->method('deactivate');

        self::assertSame($company, $this->subject->close(5));
    }

    public function testClosingAnUnknownCompanyThrows(): void
    {
        $this->companyRepository->expects(self::once())->method('get')
            ->willThrowException(new NoSuchEntityException(__('No such company.')));
        // A missing company short-circuits before any cascade.
        $this->memberRepository->expects(self::never())->method('save');
        $this->unitRepository->expects(self::never())->method('deactivate');

        $this->expectException(NoSuchEntityException::class);

        $this->subject->close(404);
    }

    private function member(int $status): CompanyMemberInterface&Stub
    {
        $member = $this->createStub(CompanyMemberInterface::class);
        $member->method('getStatus')->willReturn($status);

        return $member;
    }

    private function unit(bool $active, bool $default): CompanyUnitInterface&Stub
    {
        $unit = $this->createStub(CompanyUnitInterface::class);
        $unit->method('isActive')->willReturn($active);
        $unit->method('isDefault')->willReturn($default);

        return $unit;
    }

    private function memberList(CompanyMemberInterface ...$members): void
    {
        $result = $this->createStub(SearchResultsInterface::class);
        $result->method('getItems')->willReturn($members);
        $this->memberRepository->method('getList')->willReturn($result);
    }

    private function unitList(CompanyUnitInterface ...$units): void
    {
        $result = $this->createStub(SearchResultsInterface::class);
        $result->method('getItems')->willReturn($units);
        $this->unitRepository->method('getList')->willReturn($result);
    }
}
