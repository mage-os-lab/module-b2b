<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BSales\Test\Unit\Plugin;

use Magento\Sales\Api\Data\OrderExtensionFactory;
use Magento\Sales\Api\Data\OrderExtensionInterface;
use Magento\Sales\Api\OrderRepositoryInterface;
use Magento\Sales\Model\Order;
use MageOS\B2BSales\Plugin\ExposeOrderCompanyAttributes;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class ExposeOrderCompanyAttributesTest extends TestCase
{
    private OrderExtensionFactory&MockObject $extensionFactory;
    private ExposeOrderCompanyAttributes $plugin;

    protected function setUp(): void
    {
        $this->extensionFactory = $this->createMock(OrderExtensionFactory::class);
        $this->plugin = new ExposeOrderCompanyAttributes($this->extensionFactory);
    }

    public function testAfterGetPopulatesExtensionAttributesFromOrderData(): void
    {
        $order = $this->createMock(Order::class);
        $order->method('getData')->willReturnMap([
            ['company_id', null, 7],
            ['company_unit_id', null, 3],
            ['company_member_id', null, 42],
            ['company_name', null, 'Acme Inc'],
            ['company_unit_name', null, 'HQ'],
            ['payment_terms', null, 'net_30'],
        ]);
        $order->method('getExtensionAttributes')->willReturn(null);

        $extension = $this->createMock(OrderExtensionInterface::class);
        $this->extensionFactory->expects(self::once())->method('create')->willReturn($extension);
        $extension->expects(self::once())->method('setCompanyId')->with(7);
        $extension->expects(self::once())->method('setCompanyUnitId')->with(3);
        $extension->expects(self::once())->method('setCompanyMemberId')->with(42);
        $extension->expects(self::once())->method('setCompanyName')->with('Acme Inc');
        $extension->expects(self::once())->method('setCompanyUnitName')->with('HQ');
        $extension->expects(self::once())->method('setPaymentTerms')->with('net_30');

        $order->expects(self::once())->method('setExtensionAttributes')->with($extension);

        self::assertSame($order, $this->plugin->afterGet($this->createStub(OrderRepositoryInterface::class), $order));
    }

    public function testAfterGetLeavesAPersonalOrdersAttributesNull(): void
    {
        $order = $this->createMock(Order::class);
        $order->method('getData')->willReturn(null);
        $order->method('getExtensionAttributes')->willReturn(null);

        $extension = $this->createMock(OrderExtensionInterface::class);
        $this->extensionFactory->expects(self::once())->method('create')->willReturn($extension);
        $extension->expects(self::once())->method('setCompanyId')->with(null);
        $extension->expects(self::once())->method('setCompanyName')->with(null);
        $extension->expects(self::once())->method('setCompanyUnitName')->with(null);
        $order->expects(self::once())->method('setExtensionAttributes')->with($extension);

        $this->plugin->afterGet($this->createStub(OrderRepositoryInterface::class), $order);
    }
}
