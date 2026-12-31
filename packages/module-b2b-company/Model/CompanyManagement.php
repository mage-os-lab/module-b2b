<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Model;

use Magento\Framework\Api\SearchCriteriaBuilder;
use MageOS\B2BCompany\Api\CompanyManagementInterface;
use MageOS\B2BCompany\Api\CompanyMemberRepositoryInterface;
use MageOS\B2BCompany\Api\CompanyRepositoryInterface;
use MageOS\B2BCompany\Api\CompanyUnitRepositoryInterface;
use MageOS\B2BCompany\Api\Data\CompanyInterface;
use MageOS\B2BCompany\Api\Data\CompanyMemberInterface;
use MageOS\B2BCompany\Api\Data\CompanyUnitInterface;

/**
 * Closes companies instead of deleting them, so their orders and history survive.
 */
class CompanyManagement implements CompanyManagementInterface
{
    public function __construct(
        private readonly CompanyRepositoryInterface $companyRepository,
        private readonly CompanyMemberRepositoryInterface $memberRepository,
        private readonly CompanyUnitRepositoryInterface $unitRepository,
        private readonly SearchCriteriaBuilder $searchCriteriaBuilder
    ) {
    }

    /**
     * @inheritDoc
     */
    public function close(int $companyId): CompanyInterface
    {
        $company = $this->companyRepository->get($companyId);

        if ($company->getStatus() !== CompanyStatus::CLOSED) {
            $company->setStatus(CompanyStatus::CLOSED);
            $this->companyRepository->save($company);
        }

        $this->disableMembers($companyId);
        $this->deactivateUnits($companyId);

        return $company;
    }

    /**
     * Revoke every member's access to the closed company.
     */
    private function disableMembers(int $companyId): void
    {
        $criteria = $this->searchCriteriaBuilder
            ->addFilter(CompanyMemberInterface::COMPANY_ID, $companyId)
            ->create();

        foreach ($this->memberRepository->getList($criteria)->getItems() as $member) {
            /** @var CompanyMemberInterface $member */
            if ($member->getStatus() === MemberStatus::DISABLED) {
                continue;
            }
            $member->setStatus(MemberStatus::DISABLED);
            $this->memberRepository->save($member);
        }
    }

    /**
     * Deactivate the company's active units. The default unit is left alone so the
     * "every company keeps one default unit" invariant still holds if the company
     * is ever reopened; while closed it cannot be a buying context regardless.
     */
    private function deactivateUnits(int $companyId): void
    {
        $criteria = $this->searchCriteriaBuilder
            ->addFilter(CompanyUnitInterface::COMPANY_ID, $companyId)
            ->create();

        foreach ($this->unitRepository->getList($criteria)->getItems() as $unit) {
            /** @var CompanyUnitInterface $unit */
            if ($unit->isActive() && !$unit->isDefault()) {
                $this->unitRepository->deactivate($unit);
            }
        }
    }
}
