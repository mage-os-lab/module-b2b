<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BSales\Model;

use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Api\Data\CartInterface;
use Magento\Quote\Model\Quote;
use MageOS\B2BCompany\Api\CompanyMemberRepositoryInterface;
use MageOS\B2BCompany\Api\CompanyRepositoryInterface;
use MageOS\B2BCompany\Api\CompanyUnitManagementInterface;
use MageOS\B2BCompany\Api\CompanyUnitRepositoryInterface;
use MageOS\B2BCompany\Api\Data\CompanyMemberInterface;
use MageOS\B2BCompany\Model\MemberStatus;
use MageOS\B2BSales\Api\BuyingContextManagementInterface;
use MageOS\B2BSales\Api\Data\BuyingContextInterface;
use MageOS\B2BSales\Api\Data\BuyingContextInterfaceFactory;

/**
 * @see BuyingContextManagementInterface for the contract and the slice's design.
 */
class BuyingContextManagement implements BuyingContextManagementInterface
{
    private const COMPANY_ID = 'company_id';
    private const COMPANY_UNIT_ID = 'company_unit_id';
    private const COMPANY_MEMBER_ID = 'company_member_id';
    private const CUSTOMER_GROUP_ID = 'customer_group_id';

    public function __construct(
        private readonly CartRepositoryInterface $cartRepository,
        private readonly CompanyRepositoryInterface $companyRepository,
        private readonly CompanyMemberRepositoryInterface $memberRepository,
        private readonly CompanyUnitRepositoryInterface $unitRepository,
        private readonly CompanyUnitManagementInterface $unitManagement,
        private readonly SearchCriteriaBuilder $searchCriteriaBuilder,
        private readonly BuyingContextInterfaceFactory $contextFactory
    ) {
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

        // Non-empty switch = confirmed reprice: the group may have changed.
        // (setData('totals_collected_flag', …) is what setTotalsCollectedFlag()
        // does; using it keeps the call off Quote's magic methods.)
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

        // Revert to the customer's own price group. A guest cart keeps its own.
        $customer = $quote->getCustomer();
        if ($customer instanceof CustomerInterface && $customer->getId() !== null) {
            $quote->setData(self::CUSTOMER_GROUP_ID, (int) $customer->getGroupId());
        }
    }

    private function applyCompany(Quote $quote, int $companyId, ?int $companyUnitId): void
    {
        $customer = $quote->getCustomer();
        $customerId = $customer instanceof CustomerInterface ? $customer->getId() : null;
        if ($customerId === null) {
            throw new LocalizedException(__('A guest cart cannot buy as a company.'));
        }
        $customerId = (int) $customerId;

        $company = $this->companyRepository->get($companyId);
        $member = $this->activeMembership($customerId, $companyId);
        $unitId = $this->resolveUnitId($companyId, $companyUnitId);

        $quote->setData(self::COMPANY_ID, $companyId);
        $quote->setData(self::COMPANY_UNIT_ID, $unitId);
        $quote->setData(self::COMPANY_MEMBER_ID, (int) $member->getMemberId());

        // The only pricing lever in this slice: the cart adopts the company's
        // price group, so native group / tier prices apply. (Keeping the group
        // across cart reloads is the projection plugin in the next slice.)
        $groupId = $company->getCustomerGroupId();
        if ($groupId !== null) {
            $quote->setData(self::CUSTOMER_GROUP_ID, $groupId);
        }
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

        return (int) $unit->getUnitId();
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
