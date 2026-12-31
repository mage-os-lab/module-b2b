<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Model\Company;

use Magento\Ui\DataProvider\AbstractDataProvider;
use MageOS\B2BCompany\Api\CompanyPaymentMethodManagementInterface;
use MageOS\B2BCompany\Model\ResourceModel\Company\Collection;
use MageOS\B2BCompany\Model\ResourceModel\Company\CollectionFactory;

/**
 * Feeds the company admin form with the record being edited (empty on "New").
 */
class DataProvider extends AbstractDataProvider
{
    /**
     * @var array<int, array<string, mixed>>|null
     */
    private ?array $loadedData = null;

    /**
     * @param array<string, mixed> $meta
     * @param array<string, mixed> $data
     */
    public function __construct(
        string $name,
        string $primaryFieldName,
        string $requestFieldName,
        CollectionFactory $collectionFactory,
        private readonly CompanyPaymentMethodManagementInterface $paymentMethods,
        array $meta = [],
        array $data = []
    ) {
        /** @var Collection $collection */
        $collection = $collectionFactory->create();
        $this->collection = $collection;

        parent::__construct($name, $primaryFieldName, $requestFieldName, $meta, $data);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getData(): array
    {
        if ($this->loadedData !== null) {
            return $this->loadedData;
        }

        $this->loadedData = [];
        foreach ($this->collection->getItems() as $company) {
            $companyId = (int) $company->getId();
            $data = $company->getData();
            $data['payment_methods'] = $this->paymentMethods->getAllowedMethodCodes($companyId);
            $this->loadedData[$companyId] = $data;
        }

        return $this->loadedData;
    }
}
