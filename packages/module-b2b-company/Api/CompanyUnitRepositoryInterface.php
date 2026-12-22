<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Api;

use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Api\SearchResultsInterface;
use Magento\Framework\Exception\CouldNotDeleteException;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\NoSuchEntityException;
use MageOS\B2BCompany\Api\Data\CompanyUnitInterface;

/**
 * @api
 */
interface CompanyUnitRepositoryInterface
{
    public function save(CompanyUnitInterface $unit): CompanyUnitInterface;

    /**
     * @throws NoSuchEntityException
     */
    public function get(int $unitId): CompanyUnitInterface;

    public function getList(SearchCriteriaInterface $searchCriteria): SearchResultsInterface;

    /**
     * The default unit cannot be deleted, so a company always keeps one.
     *
     * @throws CouldNotDeleteException
     */
    public function delete(CompanyUnitInterface $unit): bool;

    /**
     * @throws NoSuchEntityException
     * @throws CouldNotDeleteException
     */
    public function deleteById(int $unitId): bool;

    /**
     * Soft-delete: retire a unit by setting is_active = 0 while keeping the row,
     * so open orders and quotes still resolve it and it can be restored. This is
     * the normal "remove a unit" action; {@see delete()} is a hard purge. The
     * default unit cannot be deactivated — a company always keeps one active unit.
     *
     * @throws CouldNotDeleteException if the unit is the default
     * @throws CouldNotSaveException
     */
    public function deactivate(CompanyUnitInterface $unit): CompanyUnitInterface;
}
