<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompanyGraphQl\Test\Unit\Model\Resolver;

use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use MageOS\B2BCompany\Api\Data\CompanyExtensionInterface;
use MageOS\B2BCompany\Api\Data\CompanyInterface;
use MageOS\B2BCompany\Api\FieldVisibilityInterface;
use MageOS\B2BCompany\Model\FieldVisibility;
use MageOS\B2BCompanyGraphQl\Model\Resolver\CompanyCustomAttributes;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;

class CompanyCustomAttributesTest extends TestCase
{
    private function resolver(): CompanyCustomAttributes
    {
        return new CompanyCustomAttributes(new FieldVisibility([
            'company' => [
                'po_reference' => FieldVisibilityInterface::TIER_CUSTOMER_READ,
                'internal_rating' => FieldVisibilityInterface::TIER_ADMIN,
            ],
        ]));
    }

    public function testItExposesCustomerReadableAttributesAndHidesAdminOnes(): void
    {
        // Both attributes carry a value; only the tier differs.
        $company = $this->companyWith(poReference: 'PO-1', internalRating: 'A');

        $result = $this->resolver()->resolve(
            $this->createStub(Field::class),
            null,
            $this->createStub(ResolveInfo::class),
            ['model' => $company]
        );

        // po_reference (customer_read) survives; internal_rating (admin) is dropped.
        self::assertSame([['code' => 'po_reference', 'value' => 'PO-1']], $result);
    }

    public function testItThrowsWhenTheCompanyModelIsMissing(): void
    {
        $this->expectException(GraphQlInputException::class);

        $this->resolver()->resolve(
            $this->createStub(Field::class),
            null,
            $this->createStub(ResolveInfo::class),
            []
        );
    }

    private function companyWith(string $poReference, string $internalRating): CompanyInterface&Stub
    {
        $extension = $this->createStub(CompanyExtensionInterface::class);
        $extension->method('getPoReference')->willReturn($poReference);
        $extension->method('getInternalRating')->willReturn($internalRating);

        $company = $this->createStub(CompanyInterface::class);
        $company->method('getExtensionAttributes')->willReturn($extension);

        return $company;
    }
}
