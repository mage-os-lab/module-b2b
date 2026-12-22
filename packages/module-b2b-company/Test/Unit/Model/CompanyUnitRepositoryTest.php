<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Test\Unit\Model;

use Magento\Framework\Api\SearchCriteria\CollectionProcessorInterface;
use Magento\Framework\Api\SearchResultsInterfaceFactory;
use Magento\Framework\Exception\CouldNotDeleteException;
use MageOS\B2BCompany\Model\CompanyUnit;
use MageOS\B2BCompany\Model\CompanyUnitFactory;
use MageOS\B2BCompany\Model\CompanyUnitRepository;
use MageOS\B2BCompany\Model\ResourceModel\CompanyUnit as CompanyUnitResource;
use MageOS\B2BCompany\Model\ResourceModel\CompanyUnit\CollectionFactory;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;

class CompanyUnitRepositoryTest extends TestCase
{
    private CompanyUnitResource&MockObject $resource;
    private CompanyUnitRepository $repository;

    protected function setUp(): void
    {
        $this->resource = $this->createMock(CompanyUnitResource::class);

        $this->repository = new CompanyUnitRepository(
            $this->resource,
            $this->createStub(CompanyUnitFactory::class),
            $this->createStub(CollectionFactory::class),
            $this->createStub(SearchResultsInterfaceFactory::class),
            $this->createStub(CollectionProcessorInterface::class)
        );
    }

    public function testItRefusesToDeleteTheDefaultUnit(): void
    {
        $this->resource->expects(self::never())->method('delete');

        $this->expectException(CouldNotDeleteException::class);

        $this->repository->delete($this->unit(isDefault: true));
    }

    public function testItDeletesANonDefaultUnit(): void
    {
        $unit = $this->unit(isDefault: false);
        $this->resource->expects(self::once())->method('delete')->with($unit);

        self::assertTrue($this->repository->delete($unit));
    }

    public function testItRefusesToDeactivateTheDefaultUnit(): void
    {
        $this->resource->expects(self::never())->method('save');

        $this->expectException(CouldNotDeleteException::class);

        $this->repository->deactivate($this->unit(isDefault: true));
    }

    public function testItDeactivatesANonDefaultUnitBySettingItInactive(): void
    {
        $unit = $this->createMock(CompanyUnit::class);
        $unit->method('isDefault')->willReturn(false);
        $unit->expects(self::once())->method('setIsActive')->with(false)->willReturnSelf();
        $this->resource->expects(self::once())->method('save')->with($unit);

        self::assertSame($unit, $this->repository->deactivate($unit));
    }

    /**
     * The concrete model, not the interface: the resource's typed
     * delete(AbstractModel) only accepts an AbstractModel, which the model is.
     */
    private function unit(bool $isDefault): CompanyUnit&Stub
    {
        $unit = $this->createStub(CompanyUnit::class);
        $unit->method('isDefault')->willReturn($isDefault);

        return $unit;
    }
}
