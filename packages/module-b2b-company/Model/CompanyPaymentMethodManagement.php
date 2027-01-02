<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Model;

use MageOS\B2BCompany\Api\CompanyPaymentMethodManagementInterface;
use MageOS\B2BCompany\Model\ResourceModel\CompanyPaymentMethod as CompanyPaymentMethodResource;
use MageOS\B2BCompany\Model\ResourceModel\CompanyPaymentMethod\CollectionFactory;

class CompanyPaymentMethodManagement implements CompanyPaymentMethodManagementInterface
{
    public function __construct(
        private readonly CollectionFactory $collectionFactory,
        private readonly CompanyPaymentMethodResource $resource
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
     * @inheritDoc
     */
    public function getConfiguredMethodCodes(int $companyId, ?int $unitId = null): array
    {
        return $this->codesFor($companyId, $unitId);
    }

    /**
     * @inheritDoc
     */
    public function setAllowedMethodCodes(int $companyId, array $methodCodes, ?int $unitId = null): void
    {
        $connection = $this->resource->getConnection();
        $table = $this->resource->getMainTable();

        $codes = array_values(
            array_unique(array_filter(array_map('strval', $methodCodes), static fn (string $c): bool => $c !== ''))
        );

        $connection->beginTransaction();
        try {
            $where = ['company_id = ?' => $companyId];
            $where[] = $unitId === null ? 'unit_id IS NULL' : $connection->quoteInto('unit_id = ?', $unitId);
            $connection->delete($table, $where);

            if ($codes !== []) {
                $connection->insertMultiple($table, array_map(
                    static fn (string $code): array => [
                        'company_id' => $companyId,
                        'unit_id' => $unitId,
                        'method_code' => $code,
                    ],
                    $codes
                ));
            }

            $connection->commit();
        } catch (\Throwable $e) {
            $connection->rollBack();
            throw $e;
        }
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
