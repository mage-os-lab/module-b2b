<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Test\Unit\Model;

use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Api\SearchResultsInterface;
use MageOS\B2BCompany\Api\CompanyUnitRepositoryInterface;
use MageOS\B2BCompany\Api\Data\CompanyUnitInterface;
use MageOS\B2BCompany\Api\Data\CompanyUnitInterfaceFactory;
use MageOS\B2BCompany\Model\CompanyUnitManagement;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;

class CompanyUnitManagementTest extends TestCase
{
    private CompanyUnitInterfaceFactory&MockObject $unitFactory;
    private CompanyUnitRepositoryInterface&MockObject $unitRepository;
    private CompanyUnitManagement $management;

    protected function setUp(): void
    {
        $this->unitFactory = $this->createMock(CompanyUnitInterfaceFactory::class);
        $this->unitRepository = $this->createMock(CompanyUnitRepositoryInterface::class);

        $searchCriteriaBuilder = $this->createStub(SearchCriteriaBuilder::class);
        $searchCriteriaBuilder->method('addFilter')->willReturnSelf();
        $searchCriteriaBuilder->method('create')->willReturn($this->createStub(SearchCriteriaInterface::class));

        $this->management = new CompanyUnitManagement(
            $this->unitFactory,
            $this->unitRepository,
            $searchCriteriaBuilder
        );
    }

    public function testItReturnsTheExistingDefaultUnit(): void
    {
        $existing = $this->createStub(CompanyUnitInterface::class);
        $this->unitRepository->expects(self::once())->method('getList')->willReturn($this->results([$existing]));
        $this->unitFactory->expects(self::never())->method('create');
        $this->unitRepository->expects(self::never())->method('save');

        self::assertSame($existing, $this->management->getDefaultUnit(7));
    }

    public function testItCreatesTheDefaultUnitWhenNoneExists(): void
    {
        $this->unitRepository->method('getList')->willReturn($this->results([]));

        $unit = $this->createMock(CompanyUnitInterface::class);
        $unit->expects(self::once())->method('setCompanyId')->with(7)->willReturnSelf();
        $unit->expects(self::once())->method('setName')
            ->with(CompanyUnitManagement::DEFAULT_UNIT_NAME)->willReturnSelf();
        $unit->expects(self::once())->method('setIsDefault')->with(true)->willReturnSelf();
        $unit->expects(self::once())->method('setIsActive')->with(true)->willReturnSelf();

        $this->unitFactory->expects(self::once())->method('create')->willReturn($unit);
        $this->unitRepository->expects(self::once())->method('save')->with($unit)->willReturn($unit);

        self::assertSame($unit, $this->management->getDefaultUnit(7));
    }

    public function testGetUnitsReturnsActiveUnitsDefaultFirstThenByName(): void
    {
        $this->unitFactory->expects(self::never())->method('create');

        $warehouse = $this->unit('Warehouse', false);
        $default = $this->unit('HQ', true);
        $atelier = $this->unit('Atelier', false);
        $this->unitRepository->expects(self::once())->method('getList')
            ->willReturn($this->results([$warehouse, $default, $atelier]));

        self::assertSame([$default, $atelier, $warehouse], $this->management->getUnits(7));
    }

    public function testGetUnitsIsEmptyWhenTheCompanyHasNoUnits(): void
    {
        $this->unitFactory->expects(self::never())->method('create');
        $this->unitRepository->expects(self::once())->method('getList')->willReturn($this->results([]));

        self::assertSame([], $this->management->getUnits(7));
    }

    private function unit(string $name, bool $isDefault): CompanyUnitInterface&Stub
    {
        $unit = $this->createStub(CompanyUnitInterface::class);
        $unit->method('getName')->willReturn($name);
        $unit->method('isDefault')->willReturn($isDefault);

        return $unit;
    }

    /**
     * @param array<int, CompanyUnitInterface> $items
     */
    private function results(array $items): SearchResultsInterface&Stub
    {
        $results = $this->createStub(SearchResultsInterface::class);
        $results->method('getItems')->willReturn($items);

        return $results;
    }
}
