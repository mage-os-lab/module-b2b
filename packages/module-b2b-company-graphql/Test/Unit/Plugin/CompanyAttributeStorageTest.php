<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompanyGraphQl\Test\Unit\Plugin;

use MageOS\B2BCompany\Api\CompanyRepositoryInterface;
use MageOS\B2BCompany\Api\Data\CompanyExtensionInterface;
use MageOS\B2BCompany\Model\Company;
use MageOS\B2BCompanyGraphQl\Plugin\CompanyAttributeStorage;
use PHPUnit\Framework\TestCase;

class CompanyAttributeStorageTest extends TestCase
{
    public function testAfterGetLoadsColumnValuesIntoExtensionAttributes(): void
    {
        $extension = $this->createMock(CompanyExtensionInterface::class);
        $extension->expects(self::once())->method('setPoReference')->with('PO-5');
        $extension->expects(self::once())->method('setInternalRating')->with('B');

        $company = $this->createMock(Company::class);
        $company->method('getExtensionAttributes')->willReturn($extension);
        $company->method('getData')->willReturnCallback(
            static fn (string $key): ?string => ['po_reference' => 'PO-5', 'internal_rating' => 'B'][$key] ?? null
        );
        $company->expects(self::once())->method('setExtensionAttributes')->with($extension)->willReturnSelf();

        $result = (new CompanyAttributeStorage())->afterGet(
            $this->createStub(CompanyRepositoryInterface::class),
            $company
        );

        self::assertSame($company, $result);
    }

    public function testBeforeSavePersistsExtensionAttributesToColumns(): void
    {
        $extension = $this->createStub(CompanyExtensionInterface::class);
        $extension->method('getPoReference')->willReturn('X');
        $extension->method('getInternalRating')->willReturn('Y');

        $written = [];
        $company = $this->createStub(Company::class);
        $company->method('getExtensionAttributes')->willReturn($extension);
        $company->method('setData')->willReturnCallback(
            function (string $key, $value) use (&$written, $company) {
                $written[$key] = $value;
                return $company;
            }
        );

        $result = (new CompanyAttributeStorage())->beforeSave(
            $this->createStub(CompanyRepositoryInterface::class),
            $company
        );

        self::assertSame(['po_reference' => 'X', 'internal_rating' => 'Y'], $written);
        self::assertSame([$company], $result);
    }
}
