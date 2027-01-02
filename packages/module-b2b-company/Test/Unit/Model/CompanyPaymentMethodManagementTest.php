<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Test\Unit\Model;

use Magento\Framework\DB\Adapter\AdapterInterface;
use MageOS\B2BCompany\Model\CompanyPaymentMethodManagement;
use MageOS\B2BCompany\Model\ResourceModel\CompanyPaymentMethod as CompanyPaymentMethodResource;
use MageOS\B2BCompany\Model\ResourceModel\CompanyPaymentMethod\Collection;
use MageOS\B2BCompany\Model\ResourceModel\CompanyPaymentMethod\CollectionFactory;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class CompanyPaymentMethodManagementTest extends TestCase
{
    public function testItReturnsTheCompanyWideCodesWhenNoUnitIsGiven(): void
    {
        $filters = [];
        $collection = $this->collection(['purchaseorder', 'checkmo'], $filters);
        $factory = $this->createMock(CollectionFactory::class);
        $factory->expects(self::once())->method('create')->willReturn($collection);

        self::assertSame(['purchaseorder', 'checkmo'], $this->reading($factory)->getAllowedMethodCodes(7));
        self::assertSame(7, $filters['company_id']);
        self::assertSame(['null' => true], $filters['unit_id']);
    }

    public function testItReturnsAnEmptyArrayWhenNothingIsConfigured(): void
    {
        $factory = $this->createMock(CollectionFactory::class);
        $factory->expects(self::once())->method('create')->willReturn($this->collection([]));

        self::assertSame([], $this->reading($factory)->getAllowedMethodCodes(7));
    }

    public function testAUnitsOwnListOverridesTheCompanyWideOne(): void
    {
        $filters = [];
        $unit = $this->collection(['banktransfer'], $filters);
        // Only one collection is built: the unit has its own list, so the
        // company-wide query never runs.
        $factory = $this->createMock(CollectionFactory::class);
        $factory->expects(self::once())->method('create')->willReturn($unit);

        self::assertSame(['banktransfer'], $this->reading($factory)->getAllowedMethodCodes(7, 4));
        self::assertSame(4, $filters['unit_id']);
    }

    public function testItFallsBackToTheCompanyWideListWhenTheUnitHasNone(): void
    {
        $unitFilters = [];
        $companyFilters = [];
        $unit = $this->collection([], $unitFilters);
        $company = $this->collection(['purchaseorder'], $companyFilters);
        $factory = $this->createMock(CollectionFactory::class);
        $factory->expects(self::exactly(2))->method('create')->willReturnOnConsecutiveCalls($unit, $company);

        self::assertSame(['purchaseorder'], $this->reading($factory)->getAllowedMethodCodes(7, 4));
        self::assertSame(4, $unitFilters['unit_id']);
        self::assertSame(['null' => true], $companyFilters['unit_id']);
    }

    public function testItDeduplicatesRepeatedCodes(): void
    {
        $factory = $this->createMock(CollectionFactory::class);
        $factory->expects(self::once())->method('create')
            ->willReturn($this->collection(['purchaseorder', 'purchaseorder', 'checkmo']));

        self::assertSame(['purchaseorder', 'checkmo'], $this->reading($factory)->getAllowedMethodCodes(7));
    }

    public function testGetConfiguredReturnsTheCompanyWideListAtCompanyScope(): void
    {
        $filters = [];
        $factory = $this->createMock(CollectionFactory::class);
        $factory->expects(self::once())->method('create')->willReturn($this->collection(['checkmo'], $filters));

        self::assertSame(['checkmo'], $this->reading($factory)->getConfiguredMethodCodes(7));
        self::assertSame(['null' => true], $filters['unit_id']);
    }

    public function testGetConfiguredReturnsAUnitsOwnList(): void
    {
        $filters = [];
        $factory = $this->createMock(CollectionFactory::class);
        $factory->expects(self::once())->method('create')->willReturn($this->collection(['banktransfer'], $filters));

        self::assertSame(['banktransfer'], $this->reading($factory)->getConfiguredMethodCodes(7, 4));
        self::assertSame(4, $filters['unit_id']);
    }

    public function testGetConfiguredDoesNotFallBackToTheCompanyWideList(): void
    {
        // A unit with no own list returns [] — NOT the company-wide list. Proven
        // by the single query: the resolving getAllowedMethodCodes() would run two.
        $factory = $this->createMock(CollectionFactory::class);
        $factory->expects(self::once())->method('create')->willReturn($this->collection([]));

        self::assertSame([], $this->reading($factory)->getConfiguredMethodCodes(7, 4));
    }

    public function testSetReplacesTheCompanyWideList(): void
    {
        $connection = $this->createMock(AdapterInterface::class);
        $connection->expects(self::once())->method('delete')
            ->with('company_payment_method', ['company_id = ?' => 7, 'unit_id IS NULL']);
        $connection->expects(self::once())->method('insertMultiple')
            ->with('company_payment_method', [
                ['company_id' => 7, 'unit_id' => null, 'method_code' => 'purchaseorder'],
                ['company_id' => 7, 'unit_id' => null, 'method_code' => 'checkmo'],
            ]);
        $connection->expects(self::once())->method('commit');

        // Duplicates and blanks are dropped before writing.
        $this->writing($connection)->setAllowedMethodCodes(7, ['purchaseorder', 'checkmo', 'purchaseorder', '']);
    }

    public function testSetAtAUnitScopeOnlyTouchesThatUnit(): void
    {
        $connection = $this->createMock(AdapterInterface::class);
        $connection->method('quoteInto')->with('unit_id = ?', 4)->willReturn('unit_id = 4');
        $connection->expects(self::once())->method('delete')
            ->with('company_payment_method', ['company_id = ?' => 7, 'unit_id = 4']);
        $connection->expects(self::once())->method('insertMultiple')
            ->with('company_payment_method', [['company_id' => 7, 'unit_id' => 4, 'method_code' => 'banktransfer']]);
        $connection->expects(self::once())->method('commit');

        $this->writing($connection)->setAllowedMethodCodes(7, ['banktransfer'], 4);
    }

    public function testSetWithNoCodesClearsTheScopeWithoutInserting(): void
    {
        $connection = $this->createMock(AdapterInterface::class);
        $connection->expects(self::once())->method('delete');
        $connection->expects(self::never())->method('insertMultiple');
        $connection->expects(self::once())->method('commit');

        $this->writing($connection)->setAllowedMethodCodes(7, []);
    }

    public function testSetRollsBackWhenWritingFails(): void
    {
        $connection = $this->createMock(AdapterInterface::class);
        $connection->method('delete')->willThrowException(new \RuntimeException('boom'));
        $connection->expects(self::never())->method('commit');
        $connection->expects(self::once())->method('rollBack');

        $this->expectException(\RuntimeException::class);
        $this->writing($connection)->setAllowedMethodCodes(7, ['checkmo']);
    }

    /**
     * A service wired for reads: the given collection factory and an unused
     * (stubbed) resource.
     */
    private function reading(CollectionFactory&MockObject $factory): CompanyPaymentMethodManagement
    {
        return new CompanyPaymentMethodManagement($factory, $this->createStub(CompanyPaymentMethodResource::class));
    }

    /**
     * A service wired for writes: a resource whose connection is $connection,
     * and an unused (stubbed) collection factory.
     */
    private function writing(AdapterInterface&MockObject $connection): CompanyPaymentMethodManagement
    {
        $resource = $this->createStub(CompanyPaymentMethodResource::class);
        $resource->method('getConnection')->willReturn($connection);
        $resource->method('getMainTable')->willReturn('company_payment_method');

        return new CompanyPaymentMethodManagement($this->createStub(CollectionFactory::class), $resource);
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
