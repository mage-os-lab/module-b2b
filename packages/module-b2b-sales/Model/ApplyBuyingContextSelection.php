<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BSales\Model;

use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Customer\Model\Session as CustomerSession;
use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Api\Data\CartInterface;
use Magento\Store\Model\StoreManagerInterface;
use MageOS\B2BSales\Api\BuyingContextManagementInterface;
use MageOS\B2BSales\Model\Session\BuyingContextSelection;

/**
 * Storefront entry point for choosing a buying option (the selector and the
 * header switcher call this). It resolves the option's cart through
 * BuyingContextManagement — which validates the selection and creates the cart
 * when the customer has none — remembers the selection on the session, and
 * points the checkout session at that cart so the next getQuote() loads this
 * option's cart rather than the newest one. GraphQL/REST clients do not need
 * this: they hold the cart id the service returns and send it on each call.
 */
class ApplyBuyingContextSelection
{
    public function __construct(
        private readonly CustomerSession $customerSession,
        private readonly CheckoutSession $checkoutSession,
        private readonly StoreManagerInterface $storeManager,
        private readonly BuyingContextManagementInterface $buyingContextManagement,
        private readonly BuyingContextSelection $selection
    ) {
    }

    /**
     * Apply a buying option for the current customer and return its cart.
     *
     * @throws LocalizedException When no customer is logged in, or the selection
     *         is not one the customer may buy as.
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     */
    public function apply(?int $companyId, ?int $companyUnitId = null): CartInterface
    {
        if (!$this->customerSession->isLoggedIn()) {
            throw new LocalizedException(__('Please sign in to choose a buying context.'));
        }

        $customerId = (int) $this->customerSession->getCustomerId();
        $storeId = (int) $this->storeManager->getStore()->getId();

        // Resolve first: this validates the option (and throws if it is not
        // buyable) before we record it, so a rejected switch leaves the session
        // selection and the active cart untouched.
        $cart = $this->buyingContextManagement->getCartForContext(
            $customerId,
            $storeId,
            $companyId,
            $companyUnitId
        );

        $this->selection->setSelection($companyId, $companyUnitId);
        $this->checkoutSession->replaceQuote($cart);

        return $cart;
    }
}
