<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BSales\Plugin;

use Magento\Customer\Model\Session as CustomerSession;
use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Api\Data\CartInterface;
use Magento\Store\Model\StoreManagerInterface;
use MageOS\B2BSales\Api\BuyingContextManagementInterface;
use MageOS\B2BSales\Model\Session\BuyingContextSelection;

/**
 * Makes the storefront load the cart of the customer's *selected* buying option
 * instead of their newest active cart (Gregor, issue #8: "Magento always loads
 * the newest one; the B2B module must load the cart of the selected option").
 *
 * Registered in the frontend area only, so REST, GraphQL and admin keep native
 * behaviour — those channels address carts by id and must not be redirected by
 * a storefront session. It only diverges once the customer has actually chosen
 * an option (hasSelection), and only for that same customer; a selection the
 * customer may no longer buy as falls back to native resolution rather than
 * erroring the page.
 */
class LoadSelectedOptionCart
{
    private bool $resolving = false;

    public function __construct(
        private readonly BuyingContextSelection $selection,
        private readonly BuyingContextManagementInterface $buyingContextManagement,
        private readonly StoreManagerInterface $storeManager,
        private readonly CustomerSession $customerSession
    ) {
    }

    /**
     * @param int|string $customerId
     * @param int[] $sharedStoreIds
     */
    public function aroundGetActiveForCustomer(
        CartRepositoryInterface $subject,
        callable $proceed,
        $customerId,
        array $sharedStoreIds = []
    ): CartInterface {
        if ($this->resolving
            || !$this->selection->hasSelection()
            || (int) $customerId !== (int) $this->customerSession->getCustomerId()
        ) {
            return $proceed($customerId, $sharedStoreIds);
        }

        $this->resolving = true;
        try {
            return $this->buyingContextManagement->getCartForContext(
                (int) $customerId,
                (int) $this->storeManager->getStore()->getId(),
                $this->selection->getCompanyId(),
                $this->selection->getUnitId()
            );
        } catch (LocalizedException) {
            // Stale or no-longer-valid selection (e.g. membership revoked, or a
            // personal option on a site that now forbids it): degrade to the
            // native active cart rather than break every storefront page.
            return $proceed($customerId, $sharedStoreIds);
        } finally {
            $this->resolving = false;
        }
    }
}
