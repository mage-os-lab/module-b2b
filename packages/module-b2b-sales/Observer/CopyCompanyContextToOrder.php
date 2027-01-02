<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BSales\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use MageOS\B2BCompany\Api\CompanyRepositoryInterface;
use MageOS\B2BCompany\Api\CompanyUnitRepositoryInterface;
use MageOS\B2BCompany\Api\Data\CompanyInterface;
use MageOS\B2BCompany\Api\Data\CompanyUnitInterface;

/**
 * Stamp the order with the cart's company context as the order is placed.
 *
 * The ids are copied verbatim so the order records who bought for whom, and the
 * company name / unit name are snapshotted so the order keeps reading right even
 * if the company or unit is later renamed, closed or removed. Payment terms are
 * a Purchase Order concept: they are snapshotted only when the order is paid by
 * Purchase Order, and the unit's own terms win over the company's when set
 * (most-specific-wins). A cart with no company (personal shopping) leaves the
 * order untouched — a plain B2C order.
 */
class CopyCompanyContextToOrder implements ObserverInterface
{
    /**
     * Magento_OfflinePayments' Purchase Order method code. Referenced as a
     * literal to avoid a module dependency just to read one constant.
     */
    private const PURCHASE_ORDER_METHOD = 'purchaseorder';

    public function __construct(
        private readonly CompanyRepositoryInterface $companyRepository,
        private readonly CompanyUnitRepositoryInterface $unitRepository
    ) {
    }

    public function execute(Observer $observer): void
    {
        $quote = $observer->getEvent()->getData('quote');
        $order = $observer->getEvent()->getData('order');
        if ($quote === null || $order === null) {
            return;
        }

        $companyId = $quote->getData('company_id');
        if ($companyId === null || $companyId === '') {
            return;
        }
        $companyId = (int) $companyId;
        $unitId = $this->toIntOrNull($quote->getData('company_unit_id'));

        $order->setData('company_id', $companyId);
        $order->setData('company_unit_id', $unitId);
        $order->setData('company_member_id', $this->toIntOrNull($quote->getData('company_member_id')));

        $company = $this->loadCompany($companyId);
        if ($company !== null) {
            $order->setData('company_name', $company->getName());
        }

        $unit = $unitId === null ? null : $this->loadUnit($unitId);
        if ($unit !== null) {
            $order->setData('company_unit_name', $unit->getName());
        }

        if ($this->isPurchaseOrder($order)) {
            $terms = $this->resolvePaymentTerms($company, $unit);
            if ($terms !== null) {
                $order->setData('payment_terms', $terms);
            }
        }
    }

    private function loadCompany(int $companyId): ?CompanyInterface
    {
        try {
            return $this->companyRepository->get($companyId);
        } catch (NoSuchEntityException $e) {
            // Company no longer loadable: keep the ids, skip the snapshot.
            return null;
        }
    }

    private function loadUnit(int $unitId): ?CompanyUnitInterface
    {
        try {
            return $this->unitRepository->get($unitId);
        } catch (NoSuchEntityException $e) {
            // Unit no longer loadable: keep the id, skip the snapshot.
            return null;
        }
    }

    private function isPurchaseOrder(mixed $order): bool
    {
        $payment = $order->getPayment();

        return $payment !== null && $payment->getMethod() === self::PURCHASE_ORDER_METHOD;
    }

    /**
     * Unit terms override the company's; each falls back to null when blank so an
     * empty unit value inherits the company, and an empty company value records
     * nothing.
     */
    private function resolvePaymentTerms(?CompanyInterface $company, ?CompanyUnitInterface $unit): ?string
    {
        $unitTerms = $unit === null ? null : $this->blankToNull($unit->getPaymentTerms());
        if ($unitTerms !== null) {
            return $unitTerms;
        }

        return $company === null ? null : $this->blankToNull($company->getPaymentTerms());
    }

    private function blankToNull(?string $value): ?string
    {
        $value = $value === null ? '' : trim($value);

        return $value === '' ? null : $value;
    }

    private function toIntOrNull(mixed $value): ?int
    {
        return ($value === null || $value === '') ? null : (int) $value;
    }
}
