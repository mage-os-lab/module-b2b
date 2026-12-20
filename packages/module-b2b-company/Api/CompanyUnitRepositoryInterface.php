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
}
