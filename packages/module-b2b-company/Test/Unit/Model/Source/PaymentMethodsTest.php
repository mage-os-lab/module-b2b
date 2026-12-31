<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Test\Unit\Model\Source;

use Magento\Payment\Model\Config as PaymentConfig;
use Magento\Payment\Model\MethodInterface;
use MageOS\B2BCompany\Model\Source\PaymentMethods;
use PHPUnit\Framework\TestCase;

class PaymentMethodsTest extends TestCase
{
    public function testItMapsActiveMethodsToOptionsSortedByLabel(): void
    {
        $config = $this->createStub(PaymentConfig::class);
        $config->method('getActiveMethods')->willReturn([
            'checkmo' => $this->method('Check / Money order'),
            'banktransfer' => $this->method('Bank Transfer'),
            // No configured title: the code stands in as the label.
            'customgate' => $this->method(''),
        ]);

        $source = new PaymentMethods($config);

        self::assertSame(
            [
                ['value' => 'banktransfer', 'label' => 'Bank Transfer'],
                ['value' => 'checkmo', 'label' => 'Check / Money order'],
                ['value' => 'customgate', 'label' => 'customgate'],
            ],
            $source->toOptionArray()
        );
    }

    public function testItIsEmptyWhenNoMethodsAreActive(): void
    {
        $config = $this->createStub(PaymentConfig::class);
        $config->method('getActiveMethods')->willReturn([]);

        self::assertSame([], (new PaymentMethods($config))->toOptionArray());
    }

    private function method(string $title): MethodInterface
    {
        $method = $this->createStub(MethodInterface::class);
        $method->method('getTitle')->willReturn($title);

        return $method;
    }
}
