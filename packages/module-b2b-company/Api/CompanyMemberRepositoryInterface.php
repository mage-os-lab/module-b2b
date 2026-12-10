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
use MageOS\B2BCompany\Api\Data\CompanyMemberInterface;

/**
 * @api
 */
interface CompanyMemberRepositoryInterface
{
    /**
     * @throws CouldNotSaveException
     */
    public function save(CompanyMemberInterface $member): CompanyMemberInterface;

    /**
     * @throws NoSuchEntityException
     */
    public function get(int $memberId): CompanyMemberInterface;

    public function getList(SearchCriteriaInterface $searchCriteria): SearchResultsInterface;

    /**
     * @throws CouldNotDeleteException
     */
    public function delete(CompanyMemberInterface $member): bool;

    /**
     * @throws NoSuchEntityException
     * @throws CouldNotDeleteException
     */
    public function deleteById(int $memberId): bool;
}
