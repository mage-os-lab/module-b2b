<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Test\Unit\Model;

use MageOS\B2BCompany\Model\CompanyPaymentMethodManagement;
use MageOS\B2BCompany\Model\ResourceModel\CompanyPaymentMethod\Collection;
use MageOS\B2BCompany\Model\ResourceModel\CompanyPaymentMethod\CollectionFactory;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class CompanyPaymentMethodManagementTest extends TestCase
{
    private CollectionFactory&MockObject $collectionFactory;
    private CompanyPaymentMethodManagement $management;

    protected function setUp(): void
    {
        $this->collectionFactory = $this->createMock(CollectionFactory::class);
        $this->management = new CompanyPaymentMethodManagement($this->collectionFactory);
    }

    public function testItReturnsTheCompanyWideCodesWhenNoUnitIsGiven(): void
    {
        $filters = [];
        $collection = $this->collection(['purchaseorder', 'checkmo'], $filters);
        $this->collectionFactory->expects(self::once())->method('create')->willReturn($collection);

        self::assertSame(['purchaseorder', 'checkmo'], $this->management->getAllowedMethodCodes(7));
        self::assertSame(7, $filters['company_id']);
        self::assertSame(['null' => true], $filters['unit_id']);
    }

    public function testItReturnsAnEmptyArrayWhenNothingIsConfigured(): void
    {
        $this->collectionFactory->expects(self::once())->method('create')->willReturn($this->collection([]));

        self::assertSame([], $this->management->getAllowedMethodCodes(7));
    }

    public function testAUnitsOwnListOverridesTheCompanyWideOne(): void
    {
        $filters = [];
        $unit = $this->collection(['banktransfer'], $filters);
        // Only one collection is built: the unit has its own list, so the
        // company-wide query never runs.
        $this->collectionFactory->expects(self::once())->method('create')->willReturn($unit);

        self::assertSame(['banktransfer'], $this->management->getAllowedMethodCodes(7, 4));
        self::assertSame(4, $filters['unit_id']);
    }

    public function testItFallsBackToTheCompanyWideListWhenTheUnitHasNone(): void
    {
        $unitFilters = [];
        $companyFilters = [];
        $unit = $this->collection([], $unitFilters);
        $company = $this->collection(['purchaseorder'], $companyFilters);
        $this->collectionFactory->expects(self::exactly(2))->method('create')
            ->willReturnOnConsecutiveCalls($unit, $company);

        self::assertSame(['purchaseorder'], $this->management->getAllowedMethodCodes(7, 4));
        self::assertSame(4, $unitFilters['unit_id']);
        self::assertSame(['null' => true], $companyFilters['unit_id']);
    }

    public function testItDeduplicatesRepeatedCodes(): void
    {
        $this->collectionFactory->expects(self::once())->method('create')
            ->willReturn($this->collection(['purchaseorder', 'purchaseorder', 'checkmo']));

        self::assertSame(['purchaseorder', 'checkmo'], $this->management->getAllowedMethodCodes(7));
    }

    /**
     * A collection stub that records the filters it is given and yields $codes.
     *
     * @param string[] $codes
     * @param array<string, mixed> $filters
     */
    private function collection(array $codes, ?array &$filters = null): Collection&MockObject
    {
        $filters ??= [];
        $collection = $this->createMock(Collection::class);
        $collection->method('addFieldToFilter')->willReturnCallback(
            function (string $field, mixed $condition) use (&$filters, $collection) {
                $filters[$field] = $condition;
                return $collection;
            }
        );
        $collection->method('getColumnValues')->with('method_code')->willReturn($codes);

        return $collection;
    }
}
