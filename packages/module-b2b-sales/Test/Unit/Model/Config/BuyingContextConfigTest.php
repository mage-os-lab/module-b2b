<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BSales\Test\Unit\Model\Config;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;
use MageOS\B2BSales\Model\Config\BuyingContextConfig;
use PHPUnit\Framework\TestCase;

class BuyingContextConfigTest extends TestCase
{
    public function testItReadsTheFlagAtStoreScope(): void
    {
        $scopeConfig = $this->createMock(ScopeConfigInterface::class);
        $scopeConfig->expects(self::once())
            ->method('isSetFlag')
            ->with('b2b/buying_context/allow_private_purchases', ScopeInterface::SCOPE_STORE, 3)
            ->willReturn(false);

        $config = new BuyingContextConfig($scopeConfig);

        self::assertFalse($config->isPrivatePurchaseAllowed(3));
    }
}
