<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Test\Unit\Model\Company;

use Magento\Framework\App\RequestInterface;
use MageOS\B2BCompany\Api\CompanyPaymentMethodManagementInterface;
use MageOS\B2BCompany\Api\CompanyUnitManagementInterface;
use MageOS\B2BCompany\Api\Data\CompanyUnitInterface;
use MageOS\B2BCompany\Model\Company;
use MageOS\B2BCompany\Model\Company\DataProvider;
use MageOS\B2BCompany\Model\ResourceModel\Company\Collection;
use MageOS\B2BCompany\Model\ResourceModel\Company\CollectionFactory;
use MageOS\B2BCompany\Model\Source\PaymentMethods;
use PHPUnit\Framework\TestCase;

class DataProviderTest extends TestCase
{
    public function testGetDataSuppliesCompanyWideAndPerUnitAllowLists(): void
    {
        $factory = $this->collectionFactory([$this->company(7, ['entity_id' => 7, 'name' => 'Acme'])]);

        $unitManagement = $this->createStub(CompanyUnitManagementInterface::class);
        $unitManagement->method('getUnits')->willReturn([
            $this->unit(4, 'HQ', true),
            $this->unit(5, 'Warehouse', false),
        ]);

        $paymentMethods = $this->createStub(CompanyPaymentMethodManagementInterface::class);
        $paymentMethods->method('getConfiguredMethodCodes')->willReturnCallback(
            static fn (int $companyId, ?int $unitId = null): array => match ($unitId) {
                null => ['checkmo'],
                4 => ['banktransfer'],
                default => [],
            }
        );

        $provider = $this->dataProvider($factory, $paymentMethods, $unitManagement, $this->source([]), $this->request(null));

        self::assertSame([
            7 => [
                'entity_id' => 7,
                'name' => 'Acme',
                'payment_methods' => ['checkmo'],
                'unit_payment_method_4' => ['banktransfer'],
                'unit_payment_method_5' => [],
                // Marker: the units the form is presenting, so Save only writes these.
                'unit_payment_methods_present' => '4,5',
            ],
        ], $provider->getData());
    }

    public function testGetMetaAddsAMultiselectPerUnit(): void
    {
        $unitManagement = $this->createStub(CompanyUnitManagementInterface::class);
        $unitManagement->method('getUnits')->willReturn([
            $this->unit(4, 'HQ', true),
            $this->unit(5, 'Warehouse', false),
        ]);
        $options = [['value' => 'checkmo', 'label' => 'Check / Money order']];

        $provider = $this->dataProvider(
            $this->collectionFactory([]),
            $this->createStub(CompanyPaymentMethodManagementInterface::class),
            $unitManagement,
            $this->source($options),
            $this->request(7),
            ['general' => ['x' => 1]]
        );

        $meta = $provider->getMeta();

        self::assertArrayHasKey('general', $meta, 'base meta is preserved');

        $fieldset = $meta['unit_payment_methods'];
        self::assertSame('fieldset', $fieldset['arguments']['data']['config']['componentType']);

        $children = $fieldset['children'];
        self::assertSame(['unit_payment_method_4', 'unit_payment_method_5'], array_keys($children));

        $hq = $children['unit_payment_method_4']['arguments']['data']['config'];
        self::assertSame('multiselect', $hq['formElement']);
        self::assertSame('HQ (Default)', (string) $hq['label']);
        self::assertSame($options, $hq['options']);

        $warehouse = $children['unit_payment_method_5']['arguments']['data']['config'];
        self::assertSame('Warehouse', (string) $warehouse['label']);
    }

    public function testGetMetaDoesNotDoubleLabelADefaultNamedDefaultUnit(): void
    {
        $unitManagement = $this->createStub(CompanyUnitManagementInterface::class);
        $unitManagement->method('getUnits')->willReturn([$this->unit(2, 'Default', true)]);

        $provider = $this->dataProvider(
            $this->collectionFactory([]),
            $this->createStub(CompanyPaymentMethodManagementInterface::class),
            $unitManagement,
            $this->source([]),
            $this->request(7)
        );

        $config = $provider->getMeta()['unit_payment_methods']['children']['unit_payment_method_2']['arguments']['data']['config'];
        self::assertSame('Default', (string) $config['label']);
    }

    public function testGetMetaLeavesTheFormUnchangedForANewCompany(): void
    {
        $unitManagement = $this->createMock(CompanyUnitManagementInterface::class);
        $unitManagement->expects(self::never())->method('getUnits');

        $provider = $this->dataProvider(
            $this->collectionFactory([]),
            $this->createStub(CompanyPaymentMethodManagementInterface::class),
            $unitManagement,
            $this->source([]),
            $this->request(null),
            ['general' => ['x' => 1]]
        );

        self::assertSame(['general' => ['x' => 1]], $provider->getMeta());
    }

    /**
     * @param array<string, mixed> $meta
     */
    private function dataProvider(
        CollectionFactory $collectionFactory,
        CompanyPaymentMethodManagementInterface $paymentMethods,
        CompanyUnitManagementInterface $unitManagement,
        PaymentMethods $source,
        RequestInterface $request,
        array $meta = []
    ): DataProvider {
        return new DataProvider(
            'b2bcompany_company_form',
            'entity_id',
            'entity_id',
            $collectionFactory,
            $paymentMethods,
            $unitManagement,
            $source,
            $request,
            $meta
        );
    }

    /**
     * @param array<int, Company> $items
     */
    private function collectionFactory(array $items): CollectionFactory
    {
        $collection = $this->createStub(Collection::class);
        $collection->method('getItems')->willReturn($items);

        $factory = $this->createStub(CollectionFactory::class);
        $factory->method('create')->willReturn($collection);

        return $factory;
    }

    /**
     * @param array<string, mixed> $data
     */
    private function company(int $id, array $data): Company
    {
        $company = $this->createStub(Company::class);
        $company->method('getId')->willReturn($id);
        $company->method('getData')->willReturn($data);

        return $company;
    }

    private function unit(int $id, string $name, bool $isDefault): CompanyUnitInterface
    {
        $unit = $this->createStub(CompanyUnitInterface::class);
        $unit->method('getUnitId')->willReturn($id);
        $unit->method('getName')->willReturn($name);
        $unit->method('isDefault')->willReturn($isDefault);

        return $unit;
    }

    /**
     * @param array<int, array{value: string, label: string}> $options
     */
    private function source(array $options): PaymentMethods
    {
        $source = $this->createStub(PaymentMethods::class);
        $source->method('toOptionArray')->willReturn($options);

        return $source;
    }

    private function request(?int $entityId): RequestInterface
    {
        $request = $this->createStub(RequestInterface::class);
        $request->method('getParam')->willReturn($entityId);

        return $request;
    }
}
