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
use MageOS\B2BCompany\Api\CompanyUnitRepositoryInterface;
use MageOS\B2BCompany\Api\Data\CompanyUnitInterface;
use MageOS\B2BCompany\Api\FieldVisibilityInterface;
use MageOS\B2BCompany\Model\FieldVisibility;
use MageOS\B2BCompanyGraphQl\Model\Resolver\CompanyUnits;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class CompanyUnitsTest extends TestCase
{
    private CompanyUnitRepositoryInterface&MockObject $unitRepository;
    private CompanyUnits $resolver;

    protected function setUp(): void
    {
        $this->unitRepository = $this->createMock(CompanyUnitRepositoryInterface::class);

        $searchCriteriaBuilder = $this->createStub(SearchCriteriaBuilder::class);
        $searchCriteriaBuilder->method('addFilter')->willReturnSelf();
        $searchCriteriaBuilder->method('create')->willReturn($this->createStub(SearchCriteriaInterface::class));

        $fieldVisibility = new FieldVisibility([
            'company_unit' => [
                'name' => FieldVisibilityInterface::TIER_CUSTOMER_READ,
                'is_default' => FieldVisibilityInterface::TIER_CUSTOMER_READ,
            ],
        ]);

        $this->resolver = new CompanyUnits($this->unitRepository, $searchCriteriaBuilder, $fieldVisibility);
    }

    public function testItThrowsWhenTheParentCompanyIsMissing(): void
    {
        $this->unitRepository->expects(self::never())->method('getList');

        $this->expectException(GraphQlInputException::class);

        // No 'model_id' in the parent value — the resolver must refuse rather than
        // silently listing every unit of company 0.
        $this->resolver->resolve($this->createStub(Field::class), null, $this->createStub(ResolveInfo::class), []);
    }

    public function testItMapsUnitsAndExposesTheDefaultFlag(): void
    {
        $default = $this->createStub(CompanyUnitInterface::class);
        $default->method('getUnitId')->willReturn(1);
        $default->method('getName')->willReturn('Default');
        $default->method('isDefault')->willReturn(true);

        $branch = $this->createStub(CompanyUnitInterface::class);
        $branch->method('getUnitId')->willReturn(2);
        $branch->method('getName')->willReturn('West Branch');
        $branch->method('isDefault')->willReturn(false);

        $results = $this->createStub(SearchResultsInterface::class);
        $results->method('getItems')->willReturn([$default, $branch]);
        $this->unitRepository->expects(self::once())->method('getList')->willReturn($results);

        $out = $this->resolver->resolve(
            $this->createStub(Field::class),
            null,
            $this->createStub(ResolveInfo::class),
            ['model_id' => 7]
        );

        self::assertSame(
            [
                ['id' => 1, 'name' => 'Default', 'is_default' => true],
                ['id' => 2, 'name' => 'West Branch', 'is_default' => false],
            ],
            $out
        );
    }
}
