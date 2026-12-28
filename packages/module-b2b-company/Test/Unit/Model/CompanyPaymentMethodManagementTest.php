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

    public function testItReturnsTheMethodCodesFilteredByCompany(): void
    {
        $collection = $this->createMock(Collection::class);
        $collection->expects(self::once())->method('addFieldToFilter')->with('company_id', 7)->willReturnSelf();
        $collection->method('getColumnValues')->willReturn(['purchaseorder', 'checkmo']);
        $this->collectionFactory->expects(self::once())->method('create')->willReturn($collection);

        self::assertSame(['purchaseorder', 'checkmo'], $this->management->getAllowedMethodCodes(7));
    }

    public function testItReturnsAnEmptyArrayWhenTheCompanyConfiguredNone(): void
    {
        $collection = $this->createMock(Collection::class);
        $collection->expects(self::once())->method('addFieldToFilter')->with('company_id', 7)->willReturnSelf();
        $collection->method('getColumnValues')->willReturn([]);
        $this->collectionFactory->expects(self::once())->method('create')->willReturn($collection);

        self::assertSame([], $this->management->getAllowedMethodCodes(7));
    }
}
