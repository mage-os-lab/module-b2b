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

/**
 * Stamp the order with the cart's company context as the order is placed.
 *
 * The ids are copied verbatim so the order records who bought for whom, and the
 * company name / payment terms are snapshotted so the order keeps reading right
 * even if the company is later renamed or removed. A cart with no company
 * (personal shopping) leaves the order untouched — a plain B2C order.
 */
class CopyCompanyContextToOrder implements ObserverInterface
{
    public function __construct(
        private readonly CompanyRepositoryInterface $companyRepository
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

        $order->setData('company_id', $companyId);
        $order->setData('company_unit_id', $this->toIntOrNull($quote->getData('company_unit_id')));
        $order->setData('company_member_id', $this->toIntOrNull($quote->getData('company_member_id')));

        try {
            $company = $this->companyRepository->get($companyId);
            $order->setData('company_name', $company->getName());
            $order->setData('payment_terms', $company->getPaymentTerms());
        } catch (NoSuchEntityException $e) {
            // Company no longer loadable: keep the ids, skip the snapshot.
        }
    }

    private function toIntOrNull(mixed $value): ?int
    {
        return ($value === null || $value === '') ? null : (int) $value;
    }
}
