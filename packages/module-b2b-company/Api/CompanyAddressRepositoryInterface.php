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
use MageOS\B2BCompany\Api\Data\CompanyAddressInterface;

/**
 * @api
 */
interface CompanyAddressRepositoryInterface
{
    /**
     * @throws CouldNotSaveException
     */
    public function save(CompanyAddressInterface $address): CompanyAddressInterface;

    /**
     * @throws NoSuchEntityException
     */
    public function get(int $addressId): CompanyAddressInterface;

    public function getList(SearchCriteriaInterface $searchCriteria): SearchResultsInterface;

    /**
     * @throws CouldNotDeleteException
     */
    public function delete(CompanyAddressInterface $address): bool;

    /**
     * @throws NoSuchEntityException
     * @throws CouldNotDeleteException
     */
    public function deleteById(int $addressId): bool;
}
