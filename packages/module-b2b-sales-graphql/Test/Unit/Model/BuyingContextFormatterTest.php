<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BSalesGraphQl\Test\Unit\Model;

use Magento\Framework\Exception\NoSuchEntityException;
use MageOS\B2BCompany\Api\CompanyRepositoryInterface;
use MageOS\B2BCompany\Api\CompanyUnitRepositoryInterface;
use MageOS\B2BCompany\Api\Data\CompanyInterface;
use MageOS\B2BCompany\Api\Data\CompanyUnitInterface;
use MageOS\B2BSales\Api\Data\BuyingContextInterface;
use MageOS\B2BSalesGraphQl\Model\BuyingContextFormatter;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;

class BuyingContextFormatterTest extends TestCase
{
    private CompanyRepositoryInterface&MockObject $companyRepository;
    private CompanyUnitRepositoryInterface&MockObject $unitRepository;
    private BuyingContextFormatter $formatter;

    protected function setUp(): void
    {
        $this->companyRepository = $this->createMock(CompanyRepositoryInterface::class);
        $this->unitRepository = $this->createMock(CompanyUnitRepositoryInterface::class);
        $this->formatter = new BuyingContextFormatter($this->companyRepository, $this->unitRepository);
    }

    public function testItFormatsACompanyContextWithResolvedNames(): void
    {
        $company = $this->createStub(CompanyInterface::class);
        $company->method('getName')->willReturn('Acme Corp');
        $unit = $this->createStub(CompanyUnitInterface::class);
        $unit->method('getName')->willReturn('Head Office');

        $this->companyRepository->expects(self::once())->method('get')->with(7)->willReturn($company);
        $this->unitRepository->expects(self::once())->method('get')->with(3)->willReturn($unit);

        self::assertSame(
            [
                'is_personal' => false,
                'company_id' => 7,
                'company_name' => 'Acme Corp',
                'company_unit_id' => 3,
                'company_unit_name' => 'Head Office',
                'company_member_id' => 5,
            ],
            $this->formatter->format($this->context(false, 7, 3, 5))
        );
    }

    public function testItFormatsAPersonalContextWithoutTouchingRepositories(): void
    {
        $this->companyRepository->expects(self::never())->method('get');
        $this->unitRepository->expects(self::never())->method('get');

        self::assertSame(
            [
                'is_personal' => true,
                'company_id' => null,
                'company_name' => null,
                'company_unit_id' => null,
                'company_unit_name' => null,
                'company_member_id' => null,
            ],
            $this->formatter->format($this->context(true, null, null, null))
        );
    }

    public function testItLeavesNamesNullWhenTheCompanyOrUnitIsGone(): void
    {
        $this->companyRepository->expects(self::once())->method('get')
            ->willThrowException(new NoSuchEntityException(__('gone')));
        $this->unitRepository->expects(self::once())->method('get')
            ->willThrowException(new NoSuchEntityException(__('gone')));

        $result = $this->formatter->format($this->context(false, 7, 3, 5));

        self::assertNull($result['company_name']);
        self::assertNull($result['company_unit_name']);
        // The ids still describe what the cart carries.
        self::assertSame(7, $result['company_id']);
        self::assertSame(3, $result['company_unit_id']);
    }

    private function context(bool $isPersonal, ?int $companyId, ?int $unitId, ?int $memberId): BuyingContextInterface&Stub
    {
        $context = $this->createStub(BuyingContextInterface::class);
        $context->method('isPersonal')->willReturn($isPersonal);
        $context->method('getCompanyId')->willReturn($companyId);
        $context->method('getCompanyUnitId')->willReturn($unitId);
        $context->method('getCompanyMemberId')->willReturn($memberId);

        return $context;
    }
}
