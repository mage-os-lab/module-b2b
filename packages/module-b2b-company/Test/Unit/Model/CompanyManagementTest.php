<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Test\Unit\Model;

use Magento\Framework\Exception\NoSuchEntityException;
use MageOS\B2BCompany\Api\CompanyRepositoryInterface;
use MageOS\B2BCompany\Api\Data\CompanyInterface;
use MageOS\B2BCompany\Model\CompanyManagement;
use MageOS\B2BCompany\Model\CompanyStatus;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class CompanyManagementTest extends TestCase
{
    private CompanyRepositoryInterface&MockObject $companyRepository;
    private CompanyManagement $subject;

    protected function setUp(): void
    {
        $this->companyRepository = $this->createMock(CompanyRepositoryInterface::class);
        $this->subject = new CompanyManagement($this->companyRepository);
    }

    public function testClosingMarksTheCompanyClosed(): void
    {
        $company = $this->createMock(CompanyInterface::class);
        $company->method('getStatus')->willReturn(CompanyStatus::APPROVED);
        $company->expects(self::once())->method('setStatus')->with(CompanyStatus::CLOSED);
        $this->companyRepository->method('get')->with(5)->willReturn($company);
        $this->companyRepository->expects(self::once())->method('save')->with($company);

        self::assertSame($company, $this->subject->close(5));
    }

    public function testAnAlreadyClosedCompanyIsNotResaved(): void
    {
        $company = $this->createMock(CompanyInterface::class);
        $company->method('getStatus')->willReturn(CompanyStatus::CLOSED);
        $company->expects(self::never())->method('setStatus');
        $this->companyRepository->method('get')->willReturn($company);
        $this->companyRepository->expects(self::never())->method('save');

        self::assertSame($company, $this->subject->close(5));
    }

    public function testClosingAnUnknownCompanyThrows(): void
    {
        $this->companyRepository->expects(self::once())->method('get')
            ->willThrowException(new NoSuchEntityException(__('No such company.')));

        $this->expectException(NoSuchEntityException::class);

        $this->subject->close(404);
    }
}
