<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BSales\Model\Config;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * Reads the storefront buying-context settings. The one setting today is whether
 * a company member may also shop privately (B2C) on a given store. A merchant
 * who runs a B2B-only website turns it off so members always buy as their
 * company there; a merchant who mixes B2B and B2C leaves it on (the default).
 * The setting is website-scoped in system.xml but read at store scope so it
 * resolves the website value for the store the cart is on.
 */
class BuyingContextConfig
{
    private const XML_PATH_ALLOW_PRIVATE_PURCHASES = 'b2b/buying_context/allow_private_purchases';

    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig
    ) {
    }

    /**
     * Whether private (B2C) purchases are allowed for members on this store.
     */
    public function isPrivatePurchaseAllowed(int $storeId): bool
    {
        return $this->scopeConfig->isSetFlag(
            self::XML_PATH_ALLOW_PRIVATE_PURCHASES,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }
}
