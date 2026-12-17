<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompanyRoles\Model;

use Magento\Framework\Api\SearchCriteriaBuilder;
use MageOS\B2BCompany\Api\CompanyMemberRepositoryInterface;
use MageOS\B2BCompany\Api\Data\CompanyMemberInterface;
use MageOS\B2BCompany\Api\MemberPermissionResolverInterface;
use MageOS\B2BCompany\Model\MemberStatus;
use MageOS\B2BCompanyRoles\Api\CompanyRoleRepositoryInterface;

/**
 * Resolves a member's capabilities by following the membership to its role:
 *   active member of (customer, company) -> role_code -> role -> resources.
 *
 * Fail-closed at every step: a customer who is not an active member, a member
 * whose role_code has no role defined for the company, or a role that does not
 * grant the token all resolve to false. This replaces Company core's deny-all
 * default once the roles module is installed.
 */
class MemberPermissions implements MemberPermissionResolverInterface
{
    public function __construct(
        private readonly CompanyMemberRepositoryInterface $memberRepository,
        private readonly SearchCriteriaBuilder $searchCriteriaBuilder,
        private readonly CompanyRoleRepositoryInterface $roleRepository
    ) {
    }

    public function isAllowed(int $customerId, int $companyId, string $permission): bool
    {
        $roleCode = $this->activeMemberRoleCode($customerId, $companyId);
        if ($roleCode === null) {
            return false;
        }

        $role = $this->roleRepository->getByCode($companyId, $roleCode);
        if ($role === null) {
            return false;
        }

        return in_array($permission, $role->getResources(), true);
    }

    private function activeMemberRoleCode(int $customerId, int $companyId): ?string
    {
        $criteria = $this->searchCriteriaBuilder
            ->addFilter(CompanyMemberInterface::CUSTOMER_ID, $customerId)
            ->addFilter(CompanyMemberInterface::COMPANY_ID, $companyId)
            ->addFilter(CompanyMemberInterface::STATUS, MemberStatus::ACTIVE)
            ->create();

        foreach ($this->memberRepository->getList($criteria)->getItems() as $member) {
            /** @var CompanyMemberInterface $member */
            return $member->getRoleCode();
        }

        return null;
    }
}
