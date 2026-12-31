<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BSales\Model;

use Magento\Customer\Model\Session as CustomerSession;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Store\Model\StoreManagerInterface;
use MageOS\B2BCompany\Api\CompanyRepositoryInterface;
use MageOS\B2BCompany\Api\CompanyMemberRepositoryInterface;
use MageOS\B2BCompany\Api\Data\CompanyInterface;
use MageOS\B2BCompany\Api\Data\CompanyMemberInterface;
use MageOS\B2BCompany\Model\CompanyStatus;
use MageOS\B2BCompany\Model\MemberStatus;
use MageOS\B2BSales\Model\Config\BuyingContextConfig;
use MageOS\B2BSales\Model\Session\BuyingContextSelection;

/**
 * Builds the list of buying options the current customer may choose from — the
 * personal (B2C) option when the store allows it, plus every company the
 * customer is an active member of and could actually order as (approved, on this
 * website) — Gregor's selector: "Private / Company X / Company Y". The option
 * the customer has selected this session is marked current. A customer with no
 * selectable memberships gets an empty list: there is nothing to switch between,
 * so the selector stays hidden.
 */
class BuyingContextOptions
{
    public function __construct(
        private readonly CustomerSession $customerSession,
        private readonly CompanyMemberRepositoryInterface $memberRepository,
        private readonly CompanyRepositoryInterface $companyRepository,
        private readonly SearchCriteriaBuilder $searchCriteriaBuilder,
        private readonly BuyingContextSelection $selection,
        private readonly BuyingContextConfig $config,
        private readonly StoreManagerInterface $storeManager
    ) {
    }

    /**
     * @return BuyingContextOption[]
     */
    public function getForCurrentCustomer(): array
    {
        if (!$this->customerSession->isLoggedIn()) {
            return [];
        }

        $companies = $this->companiesOf((int) $this->customerSession->getCustomerId());
        if ($companies === []) {
            return [];
        }

        $hasSelection = $this->selection->hasSelection();
        $selectedCompanyId = $this->selection->getCompanyId();

        $options = [];
        if ($this->config->isPrivatePurchaseAllowed((int) $this->storeManager->getStore()->getId())) {
            $options[] = new BuyingContextOption(
                null,
                (string) __('Personal'),
                true,
                $hasSelection && $selectedCompanyId === null
            );
        }

        foreach ($companies as $companyId => $name) {
            $options[] = new BuyingContextOption(
                $companyId,
                $name,
                false,
                $hasSelection && $selectedCompanyId === $companyId
            );
        }

        return $options;
    }

    /**
     * Active-membership companies of the customer that are actually selectable,
     * id => name, deduplicated.
     *
     * @return array<int, string>
     */
    private function companiesOf(int $customerId): array
    {
        $criteria = $this->searchCriteriaBuilder
            ->addFilter(CompanyMemberInterface::CUSTOMER_ID, $customerId)
            ->addFilter(CompanyMemberInterface::STATUS, MemberStatus::ACTIVE)
            ->create();

        $websiteId = (int) $this->storeManager->getStore()->getWebsiteId();

        $companies = [];
        foreach ($this->memberRepository->getList($criteria)->getItems() as $member) {
            /** @var CompanyMemberInterface $member */
            $companyId = (int) $member->getCompanyId();
            if (isset($companies[$companyId])) {
                continue;
            }
            try {
                $company = $this->companyRepository->get($companyId);
            } catch (NoSuchEntityException) {
                // Membership points at a company that no longer exists; skip it.
                continue;
            }
            if (!$this->isSelectable($company, $websiteId)) {
                continue;
            }
            $companies[$companyId] = (string) $company->getName();
        }

        return $companies;
    }

    /**
     * Only offer a company the customer could actually place an order as: it must
     * be approved and, when its website is set, sell on the current website. This
     * mirrors the company-level checks in BuyingContextManagement::getCartForContext
     * so the selector never lists an option that would be rejected on submit (the
     * apply-time validation stays as the authoritative backstop).
     */
    private function isSelectable(CompanyInterface $company, int $websiteId): bool
    {
        if ($company->getStatus() !== CompanyStatus::APPROVED) {
            return false;
        }

        $companyWebsiteId = $company->getWebsiteId();

        return $companyWebsiteId === null || (int) $companyWebsiteId === $websiteId;
    }
}
