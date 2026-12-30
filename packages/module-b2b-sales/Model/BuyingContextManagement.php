<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BSales\Model;

use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Api\Data\CartInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\QuoteFactory;
use MageOS\B2BCompany\Api\CompanyMemberRepositoryInterface;
use MageOS\B2BCompany\Api\CompanyRepositoryInterface;
use MageOS\B2BCompany\Api\CompanyUnitManagementInterface;
use MageOS\B2BCompany\Api\CompanyUnitRepositoryInterface;
use MageOS\B2BCompany\Api\Data\CompanyInterface;
use MageOS\B2BCompany\Api\Data\CompanyMemberInterface;
use MageOS\B2BCompany\Model\CompanyStatus;
use MageOS\B2BCompany\Model\MemberStatus;
use MageOS\B2BSales\Api\BuyingContextManagementInterface;
use MageOS\B2BSales\Api\Data\BuyingContextInterface;
use MageOS\B2BSales\Api\Data\BuyingContextInterfaceFactory;
use MageOS\B2BSales\Model\Config\BuyingContextConfig;

/**
 * @see BuyingContextManagementInterface for the contract and the slice's design.
 */
class BuyingContextManagement implements BuyingContextManagementInterface
{
    private const COMPANY_ID = 'company_id';
    private const COMPANY_UNIT_ID = 'company_unit_id';
    private const COMPANY_MEMBER_ID = 'company_member_id';

    public function __construct(
        private readonly CartRepositoryInterface $cartRepository,
        private readonly CompanyRepositoryInterface $companyRepository,
        private readonly CompanyMemberRepositoryInterface $memberRepository,
        private readonly CompanyUnitRepositoryInterface $unitRepository,
        private readonly CompanyUnitManagementInterface $unitManagement,
        private readonly SearchCriteriaBuilder $searchCriteriaBuilder,
        private readonly BuyingContextInterfaceFactory $contextFactory,
        private readonly QuoteFactory $quoteFactory,
        private readonly CustomerRepositoryInterface $customerRepository,
        private readonly BuyingContextConfig $config
    ) {
    }

    public function getCartForContext(
        int $customerId,
        int $storeId,
        ?int $companyId,
        ?int $companyUnitId = null
    ): CartInterface {
        if ($companyId === null) {
            $this->assertPrivatePurchaseAllowed($customerId, $storeId);
        }

        $cart = $this->findActiveCart($customerId, $storeId, $companyId)
            ?? $this->createCart($customerId, $storeId);

        // setContext validates the selection, stamps the columns, reprices and
        // saves — the same code path a later switch of this cart would take.
        $this->setContext($cart, $companyId, $companyUnitId);

        return $cart;
    }

    public function setContext(
        CartInterface $cart,
        ?int $companyId,
        ?int $companyUnitId = null
    ): BuyingContextInterface {
        $quote = $this->asQuote($cart);

        if ($companyId === null) {
            $this->applyPersonal($quote);
        } else {
            $this->applyCompany($quote, $companyId, $companyUnitId);
        }

        // Repoint the cart and recollect totals. Prices follow the member's own
        // customer group today (B2B no longer touches the group — Gregor rule 2);
        // company pricing arrives later via PriceList. (setData('totals_collected_flag', …)
        // is what setTotalsCollectedFlag() does; using it keeps the call off
        // Quote's magic methods.)
        $quote->setData('totals_collected_flag', false);
        $quote->collectTotals();
        $this->cartRepository->save($quote);

        return $this->getContext($quote);
    }

    public function getContext(CartInterface $cart): BuyingContextInterface
    {
        $quote = $this->asQuote($cart);

        return $this->contextFactory->create([
            'companyId' => $this->readInt($quote, self::COMPANY_ID),
            'companyUnitId' => $this->readInt($quote, self::COMPANY_UNIT_ID),
            'companyMemberId' => $this->readInt($quote, self::COMPANY_MEMBER_ID),
        ]);
    }

    private function applyPersonal(Quote $quote): void
    {
        $quote->setData(self::COMPANY_ID, null);
        $quote->setData(self::COMPANY_UNIT_ID, null);
        $quote->setData(self::COMPANY_MEMBER_ID, null);
    }

    private function applyCompany(Quote $quote, int $companyId, ?int $companyUnitId): void
    {
        $customer = $quote->getCustomer();
        $customerId = $customer instanceof CustomerInterface ? $customer->getId() : null;
        if ($customerId === null) {
            throw new LocalizedException(__('A guest cart cannot buy as a company.'));
        }
        $customerId = (int) $customerId;

        // The selection is valid only for an approved company, on that company's
        // website, and for an active member of it. (B2B does not touch the cart's
        // customer group — pricing follows the member's own group until PriceList.)
        $company = $this->companyRepository->get($companyId);
        $this->assertBuyable($company, $quote);
        $member = $this->activeMembership($customerId, $companyId);
        $unitId = $this->resolveUnitId($companyId, $companyUnitId);

        $quote->setData(self::COMPANY_ID, $companyId);
        $quote->setData(self::COMPANY_UNIT_ID, $unitId);
        $quote->setData(self::COMPANY_MEMBER_ID, (int) $member->getMemberId());
    }

    /**
     * A company member may be barred from shopping privately on a website the
     * merchant runs as B2B-only (Gregor / Lau, issue #8). Non-members always may:
     * the restriction is about mingling company and personal buying, which only
     * a member can do. Checked only on the personal option, once, at selection.
     */
    private function assertPrivatePurchaseAllowed(int $customerId, int $storeId): void
    {
        if ($this->config->isPrivatePurchaseAllowed($storeId)) {
            return;
        }

        if ($this->hasActiveMembership($customerId)) {
            throw new LocalizedException(
                __('Private purchases are not allowed here; please buy as your company.')
            );
        }
    }

    private function hasActiveMembership(int $customerId): bool
    {
        $this->searchCriteriaBuilder
            ->addFilter(CompanyMemberInterface::CUSTOMER_ID, $customerId)
            ->addFilter(CompanyMemberInterface::STATUS, MemberStatus::ACTIVE)
            ->setPageSize(1);

        return $this->memberRepository->getList($this->searchCriteriaBuilder->create())->getTotalCount() > 0;
    }

    private function activeMembership(int $customerId, int $companyId): CompanyMemberInterface
    {
        $this->searchCriteriaBuilder
            ->addFilter(CompanyMemberInterface::CUSTOMER_ID, $customerId)
            ->addFilter(CompanyMemberInterface::COMPANY_ID, $companyId)
            ->addFilter(CompanyMemberInterface::STATUS, MemberStatus::ACTIVE);

        $items = $this->memberRepository->getList($this->searchCriteriaBuilder->create())->getItems();
        $member = reset($items);
        if (!$member instanceof CompanyMemberInterface) {
            throw new LocalizedException(__('You are not an active member of this company.'));
        }

        return $member;
    }

    private function assertBuyable(CompanyInterface $company, Quote $quote): void
    {
        if ($company->getStatus() !== CompanyStatus::APPROVED) {
            throw new LocalizedException(__('This company is not approved to place orders.'));
        }

        // A company sells on one website; a selection is valid only there. The
        // website is optional on the company for now, so skip the check until set.
        $companyWebsiteId = $company->getWebsiteId();
        if ($companyWebsiteId !== null && (int) $quote->getStore()->getWebsiteId() !== $companyWebsiteId) {
            throw new LocalizedException(__('This company cannot buy on this website.'));
        }
    }

    private function resolveUnitId(int $companyId, ?int $companyUnitId): int
    {
        if ($companyUnitId === null) {
            return (int) $this->unitManagement->getDefaultUnit($companyId)->getUnitId();
        }

        $unit = $this->unitRepository->get($companyUnitId);
        if ($unit->getCompanyId() !== $companyId) {
            throw new LocalizedException(
                __('Unit %1 does not belong to this company.', $companyUnitId)
            );
        }
        if (!$unit->isActive()) {
            throw new LocalizedException(__('Unit %1 is closed.', $companyUnitId));
        }

        return (int) $unit->getUnitId();
    }

    /**
     * The customer's active cart for an option, or null if they have none yet.
     * The option is the company (null = personal), so a customer keeps one
     * active quote per company plus a personal one, distinguished by company_id.
     */
    private function findActiveCart(int $customerId, int $storeId, ?int $companyId): ?CartInterface
    {
        $this->searchCriteriaBuilder
            ->addFilter('customer_id', $customerId)
            ->addFilter('store_id', $storeId)
            ->addFilter('is_active', 1);

        if ($companyId === null) {
            $this->searchCriteriaBuilder->addFilter('company_id', true, 'null');
        } else {
            $this->searchCriteriaBuilder->addFilter('company_id', $companyId);
        }

        $items = $this->cartRepository->getList($this->searchCriteriaBuilder->create())->getItems();
        $cart = reset($items);

        return $cart instanceof CartInterface ? $cart : null;
    }

    private function createCart(int $customerId, int $storeId): Quote
    {
        $quote = $this->quoteFactory->create();
        $quote->setStoreId($storeId);
        $quote->setCustomer($this->customerRepository->getById($customerId));
        $quote->setCustomerIsGuest(false);
        $quote->setData('is_active', 1);

        return $quote;
    }

    private function asQuote(CartInterface $cart): Quote
    {
        if (!$cart instanceof Quote) {
            throw new LocalizedException(__('This cart type is not supported for buying contexts.'));
        }

        return $cart;
    }

    private function readInt(Quote $quote, string $key): ?int
    {
        $value = $quote->getData($key);

        return ($value === null || $value === '') ? null : (int) $value;
    }
}
