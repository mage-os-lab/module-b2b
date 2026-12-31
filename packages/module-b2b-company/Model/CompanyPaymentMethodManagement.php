<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Model;

use MageOS\B2BCompany\Api\CompanyPaymentMethodManagementInterface;
use MageOS\B2BCompany\Model\ResourceModel\CompanyPaymentMethod\CollectionFactory;

class CompanyPaymentMethodManagement implements CompanyPaymentMethodManagementInterface
{
    public function __construct(
        private readonly CollectionFactory $collectionFactory
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getAllowedMethodCodes(int $companyId, ?int $unitId = null): array
    {
        if ($unitId !== null) {
            $unitCodes = $this->codesFor($companyId, $unitId);
            if ($unitCodes !== []) {
                return $unitCodes;
            }
        }

        return $this->codesFor($companyId, null);
    }

    /**
     * Method codes configured at one scope: a given unit, or (null) the company
     * itself — the rows with no unit.
     *
     * @return string[]
     */
    private function codesFor(int $companyId, ?int $unitId): array
    {
        $collection = $this->collectionFactory->create();
        $collection->addFieldToFilter('company_id', $companyId);
        $collection->addFieldToFilter('unit_id', $unitId === null ? ['null' => true] : $unitId);

        return array_values(array_unique(array_map('strval', $collection->getColumnValues('method_code'))));
    }
}
