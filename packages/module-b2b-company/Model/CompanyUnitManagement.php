<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Model;

use Magento\Framework\Api\SearchCriteriaBuilder;
use MageOS\B2BCompany\Api\CompanyUnitManagementInterface;
use MageOS\B2BCompany\Api\CompanyUnitRepositoryInterface;
use MageOS\B2BCompany\Api\Data\CompanyUnitInterface;
use MageOS\B2BCompany\Api\Data\CompanyUnitInterfaceFactory;

class CompanyUnitManagement implements CompanyUnitManagementInterface
{
    /**
     * The name the auto-created default unit is given. A plain label, not a
     * code — the "default" meaning lives in the is_default flag.
     */
    public const DEFAULT_UNIT_NAME = 'Default';

    public function __construct(
        private readonly CompanyUnitInterfaceFactory $unitFactory,
        private readonly CompanyUnitRepositoryInterface $unitRepository,
        private readonly SearchCriteriaBuilder $searchCriteriaBuilder
    ) {
    }

    public function getDefaultUnit(int $companyId): CompanyUnitInterface
    {
        $criteria = $this->searchCriteriaBuilder
            ->addFilter(CompanyUnitInterface::COMPANY_ID, $companyId)
            ->addFilter(CompanyUnitInterface::IS_DEFAULT, 1)
            ->create();

        foreach ($this->unitRepository->getList($criteria)->getItems() as $unit) {
            /** @var CompanyUnitInterface $unit */
            return $unit;
        }

        $unit = $this->unitFactory->create();
        $unit->setCompanyId($companyId)
            ->setName(self::DEFAULT_UNIT_NAME)
            ->setIsDefault(true)
            ->setIsActive(true);

        return $this->unitRepository->save($unit);
    }

    public function getUnits(int $companyId): array
    {
        $criteria = $this->searchCriteriaBuilder
            ->addFilter(CompanyUnitInterface::COMPANY_ID, $companyId)
            ->addFilter(CompanyUnitInterface::IS_ACTIVE, 1)
            ->create();

        $units = array_values($this->unitRepository->getList($criteria)->getItems());

        usort($units, static function (CompanyUnitInterface $a, CompanyUnitInterface $b): int {
            if ($a->isDefault() !== $b->isDefault()) {
                return $a->isDefault() ? -1 : 1;
            }

            return strcmp($a->getName(), $b->getName());
        });

        return $units;
    }
}
