<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BSales\Plugin;

use Magento\Sales\Api\Data\OrderExtensionFactory;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Api\Data\OrderSearchResultInterface;
use Magento\Sales\Api\OrderRepositoryInterface;

/**
 * Surface the order's company context (stored as columns) as read-only
 * extension attributes, so API and service-contract consumers see who an order
 * was placed for without reaching into raw data.
 */
class ExposeOrderCompanyAttributes
{
    public function __construct(
        private readonly OrderExtensionFactory $extensionFactory
    ) {
    }

    public function afterGet(OrderRepositoryInterface $subject, OrderInterface $order): OrderInterface
    {
        $this->populate($order);

        return $order;
    }

    public function afterGetList(
        OrderRepositoryInterface $subject,
        OrderSearchResultInterface $result
    ): OrderSearchResultInterface {
        foreach ($result->getItems() as $order) {
            $this->populate($order);
        }

        return $result;
    }

    private function populate(OrderInterface $order): void
    {
        /** @var \Magento\Sales\Model\Order $order */
        $extension = $order->getExtensionAttributes() ?? $this->extensionFactory->create();

        $extension->setCompanyId($this->toIntOrNull($order->getData('company_id')));
        $extension->setCompanyUnitId($this->toIntOrNull($order->getData('company_unit_id')));
        $extension->setCompanyMemberId($this->toIntOrNull($order->getData('company_member_id')));

        $companyName = $order->getData('company_name');
        $extension->setCompanyName($companyName !== null ? (string) $companyName : null);

        $unitName = $order->getData('company_unit_name');
        $extension->setCompanyUnitName($unitName !== null ? (string) $unitName : null);

        $paymentTerms = $order->getData('payment_terms');
        $extension->setPaymentTerms($paymentTerms !== null ? (string) $paymentTerms : null);

        $order->setExtensionAttributes($extension);
    }

    private function toIntOrNull(mixed $value): ?int
    {
        return ($value === null || $value === '') ? null : (int) $value;
    }
}
