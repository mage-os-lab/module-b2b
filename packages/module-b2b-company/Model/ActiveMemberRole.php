<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Model;

use Magento\Framework\Api\SearchCriteriaBuilder;
use MageOS\B2BCompany\Api\CompanyMemberRepositoryInterface;
use MageOS\B2BCompany\Api\Data\CompanyMemberInterface;

/**
 * Resolves the role code a customer acts under in a company — the entry point for
 * permission resolution. A customer who is not an active member resolves to null
 * (fail-closed), so a disabled or absent membership grants nothing.
 *
 * Shared by the core default resolver and the roles module so both agree on who
 * the member is and which role they hold.
 */
class ActiveMemberRole
{
    public function __construct(
        private readonly CompanyMemberRepositoryInterface $memberRepository,
        private readonly SearchCriteriaBuilder $searchCriteriaBuilder
    ) {
    }

    /**
     * The role code of the customer's active membership in the company, or null if
     * they are not an active member. A member holds one company-wide role today;
     * a per-unit dimension will be added when CompanyStructure records one.
     */
    public function forCustomer(int $customerId, int $companyId): ?string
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
