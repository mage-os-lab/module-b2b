<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompanyRoles\Api;

use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Api\SearchResultsInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use MageOS\B2BCompanyRoles\Api\Data\CompanyRoleInterface;

interface CompanyRoleRepositoryInterface
{
    public function save(CompanyRoleInterface $role): CompanyRoleInterface;

    /**
     * @throws NoSuchEntityException
     */
    public function get(int $roleId): CompanyRoleInterface;

    /**
     * The role for a company/role_code pair, or null when none is defined.
     * This is the lookup the permission resolver uses: the member carries a
     * role_code, this turns it into the role (and its capabilities).
     */
    public function getByCode(int $companyId, string $roleCode): ?CompanyRoleInterface;

    public function getList(SearchCriteriaInterface $searchCriteria): SearchResultsInterface;

    public function delete(CompanyRoleInterface $role): bool;

    /**
     * @throws NoSuchEntityException
     */
    public function deleteById(int $roleId): bool;
}
