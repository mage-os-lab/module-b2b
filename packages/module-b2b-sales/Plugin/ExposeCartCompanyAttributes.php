<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BSales\Plugin;

use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Api\Data\CartExtensionFactory;
use Magento\Quote\Api\Data\CartInterface;
use Magento\Quote\Api\Data\CartSearchResultsInterface;

/**
 * Surface the cart's company context (stored as columns) as extension
 * attributes on reads, so the storefront and API see which company / unit /
 * member a cart is for.
 */
class ExposeCartCompanyAttributes
{
    public function __construct(
        private readonly CartExtensionFactory $extensionFactory
    ) {
    }

    public function afterGet(CartRepositoryInterface $subject, CartInterface $quote): CartInterface
    {
        $this->populate($quote);

        return $quote;
    }

    public function afterGetActive(CartRepositoryInterface $subject, CartInterface $quote): CartInterface
    {
        $this->populate($quote);

        return $quote;
    }

    public function afterGetList(
        CartRepositoryInterface $subject,
        CartSearchResultsInterface $result
    ): CartSearchResultsInterface {
        foreach ($result->getItems() as $quote) {
            $this->populate($quote);
        }

        return $result;
    }

    private function populate(CartInterface $quote): void
    {
        /** @var \Magento\Quote\Model\Quote $quote */
        $extension = $quote->getExtensionAttributes() ?? $this->extensionFactory->create();

        $extension->setCompanyId($this->toIntOrNull($quote->getData('company_id')));
        $extension->setCompanyUnitId($this->toIntOrNull($quote->getData('company_unit_id')));
        $extension->setCompanyMemberId($this->toIntOrNull($quote->getData('company_member_id')));

        $quote->setExtensionAttributes($extension);
    }

    private function toIntOrNull(mixed $value): ?int
    {
        return ($value === null || $value === '') ? null : (int) $value;
    }
}
