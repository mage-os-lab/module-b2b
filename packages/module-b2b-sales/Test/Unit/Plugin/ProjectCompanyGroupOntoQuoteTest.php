<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BSales\Test\Unit\Plugin;

use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Quote\Model\Quote;
use MageOS\B2BCompany\Api\CompanyRepositoryInterface;
use MageOS\B2BCompany\Api\Data\CompanyInterface;
use MageOS\B2BSales\Plugin\ProjectCompanyGroupOntoQuote;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class ProjectCompanyGroupOntoQuoteTest extends TestCase
{
    private CompanyRepositoryInterface&MockObject $companyRepository;
    private ProjectCompanyGroupOntoQuote $plugin;

    protected function setUp(): void
    {
        $this->companyRepository = $this->createMock(CompanyRepositoryInterface::class);
        $this->plugin = new ProjectCompanyGroupOntoQuote($this->companyRepository);
    }

    public function testItForcesTheCompanyPriceGroupOnACompanyCart(): void
    {
        $company = $this->createStub(CompanyInterface::class);
        $company->method('getCustomerGroupId')->willReturn(42);
        $this->companyRepository->expects(self::once())->method('get')->with(7)->willReturn($company);

        $quote = $this->quote(companyId: 7);
        $quote->expects(self::once())->method('setData')->with('customer_group_id', 42);

        self::assertSame($quote, $this->plugin->afterSetCustomer($quote, $quote));
    }

    public function testItLeavesAPersonalCartUntouched(): void
    {
        $this->companyRepository->expects(self::never())->method('get');

        $quote = $this->quote(companyId: null);
        $quote->expects(self::never())->method('setData');

        self::assertSame($quote, $this->plugin->afterSetCustomer($quote, $quote));
    }

    public function testItLeavesTheGroupWhenTheCompanyIsGone(): void
    {
        $this->companyRepository->expects(self::once())->method('get')
            ->willThrowException(new NoSuchEntityException(__('gone')));

        $quote = $this->quote(companyId: 7);
        $quote->expects(self::never())->method('setData');

        self::assertSame($quote, $this->plugin->afterSetCustomer($quote, $quote));
    }

    public function testItLeavesTheGroupWhenTheCompanyHasNoPriceGroup(): void
    {
        $company = $this->createStub(CompanyInterface::class);
        $company->method('getCustomerGroupId')->willReturn(null);
        $this->companyRepository->expects(self::once())->method('get')->willReturn($company);

        $quote = $this->quote(companyId: 7);
        $quote->expects(self::never())->method('setData');

        self::assertSame($quote, $this->plugin->afterSetCustomer($quote, $quote));
    }

    private function quote(?int $companyId): Quote&MockObject
    {
        $quote = $this->createMock(Quote::class);
        $quote->method('getData')->with('company_id')->willReturn($companyId);

        return $quote;
    }
}
