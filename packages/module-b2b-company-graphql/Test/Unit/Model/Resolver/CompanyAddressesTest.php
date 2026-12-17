<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompanyGraphQl\Test\Unit\Model\Resolver;

use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Api\SearchResultsInterface;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use MageOS\B2BCompany\Api\CompanyAddressRepositoryInterface;
use MageOS\B2BCompany\Api\Data\CompanyAddressInterface;
use MageOS\B2BCompany\Api\FieldVisibilityInterface;
use MageOS\B2BCompany\Model\FieldVisibility;
use MageOS\B2BCompanyGraphQl\Model\Resolver\CompanyAddresses;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;

class CompanyAddressesTest extends TestCase
{
    private CompanyAddressRepositoryInterface&MockObject $addressRepository;
    private CompanyAddresses $resolver;

    protected function setUp(): void
    {
        $this->addressRepository = $this->createMock(CompanyAddressRepositoryInterface::class);

        $searchCriteriaBuilder = $this->createStub(SearchCriteriaBuilder::class);
        $searchCriteriaBuilder->method('addFilter')->willReturnSelf();
        $searchCriteriaBuilder->method('create')->willReturn($this->createStub(SearchCriteriaInterface::class));

        $fieldVisibility = new FieldVisibility([
            'company_address' => [
                'type' => FieldVisibilityInterface::TIER_CUSTOMER_READ,
                'street' => FieldVisibilityInterface::TIER_CUSTOMER_READ,
                'city' => FieldVisibilityInterface::TIER_CUSTOMER_READ,
                'region' => FieldVisibilityInterface::TIER_CUSTOMER_READ,
                'postcode' => FieldVisibilityInterface::TIER_CUSTOMER_READ,
                'country_id' => FieldVisibilityInterface::TIER_CUSTOMER_READ,
                'telephone' => FieldVisibilityInterface::TIER_CUSTOMER_READ,
            ],
        ]);

        $this->resolver = new CompanyAddresses($this->addressRepository, $searchCriteriaBuilder, $fieldVisibility);
    }

    public function testItThrowsWhenTheParentCompanyIsMissing(): void
    {
        $this->addressRepository->expects(self::never())->method('getList');

        $this->expectException(GraphQlInputException::class);

        $this->resolver->resolve($this->createStub(Field::class), null, $this->createStub(ResolveInfo::class), []);
    }

    public function testItMapsAddresses(): void
    {
        $address = $this->createStub(CompanyAddressInterface::class);
        $address->method('getAddressId')->willReturn(3);
        $address->method('getType')->willReturn('billing');
        $address->method('getStreet')->willReturn('1 Market St');
        $address->method('getCity')->willReturn('Austin');
        $address->method('getRegion')->willReturn('TX');
        $address->method('getPostcode')->willReturn('73301');
        $address->method('getCountryId')->willReturn('US');
        $address->method('getTelephone')->willReturn('555-0100');

        $results = $this->createStub(SearchResultsInterface::class);
        $results->method('getItems')->willReturn([$address]);
        $this->addressRepository->expects(self::once())->method('getList')->willReturn($results);

        $out = $this->resolver->resolve(
            $this->createStub(Field::class),
            null,
            $this->createStub(ResolveInfo::class),
            ['model_id' => 7]
        );

        self::assertSame(
            [[
                'id' => 3,
                'type' => 'billing',
                'street' => '1 Market St',
                'city' => 'Austin',
                'region' => 'TX',
                'postcode' => '73301',
                'country_id' => 'US',
                'telephone' => '555-0100',
            ]],
            $out
        );
    }
}
