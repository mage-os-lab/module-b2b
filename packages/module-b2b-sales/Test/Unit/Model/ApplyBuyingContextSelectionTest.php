<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BSales\Test\Unit\Model;

use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Customer\Model\Session as CustomerSession;
use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Model\Quote;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use MageOS\B2BSales\Api\BuyingContextManagementInterface;
use MageOS\B2BSales\Model\ApplyBuyingContextSelection;
use MageOS\B2BSales\Model\Session\BuyingContextSelection;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;

class ApplyBuyingContextSelectionTest extends TestCase
{
    private CustomerSession&Stub $customerSession;
    private CheckoutSession&MockObject $checkoutSession;
    private BuyingContextManagementInterface&MockObject $management;
    private BuyingContextSelection&MockObject $selection;
    private ApplyBuyingContextSelection $subject;

    protected function setUp(): void
    {
        $this->customerSession = $this->createStub(CustomerSession::class);
        $this->checkoutSession = $this->createMock(CheckoutSession::class);
        $this->management = $this->createMock(BuyingContextManagementInterface::class);
        $this->selection = $this->createMock(BuyingContextSelection::class);

        $store = $this->createStub(StoreInterface::class);
        $store->method('getId')->willReturn(1);
        $storeManager = $this->createStub(StoreManagerInterface::class);
        $storeManager->method('getStore')->willReturn($store);

        $this->subject = new ApplyBuyingContextSelection(
            $this->customerSession,
            $this->checkoutSession,
            $storeManager,
            $this->management,
            $this->selection
        );
    }

    public function testItRejectsAGuest(): void
    {
        $this->customerSession->method('isLoggedIn')->willReturn(false);
        $this->management->expects(self::never())->method('getCartForContext');
        $this->selection->expects(self::never())->method('setSelection');
        $this->checkoutSession->expects(self::never())->method('replaceQuote');

        $this->expectException(LocalizedException::class);

        $this->subject->apply(7, 3);
    }

    public function testItResolvesTheCartStoresTheSelectionAndRepointsTheSession(): void
    {
        $this->customerSession->method('isLoggedIn')->willReturn(true);
        $this->customerSession->method('getCustomerId')->willReturn(42);

        $cart = $this->createStub(Quote::class);
        $this->management->expects(self::once())->method('getCartForContext')
            ->with(42, 1, 7, 3)->willReturn($cart);

        $this->selection->expects(self::once())->method('setSelection')->with(7, 3);
        $this->checkoutSession->expects(self::once())->method('replaceQuote')->with($cart);

        self::assertSame($cart, $this->subject->apply(7, 3));
    }

    public function testARejectedSelectionLeavesTheSessionUntouched(): void
    {
        $this->customerSession->method('isLoggedIn')->willReturn(true);
        $this->customerSession->method('getCustomerId')->willReturn(42);
        $this->management->expects(self::once())->method('getCartForContext')
            ->willThrowException(new LocalizedException(__('You are not an active member of this company.')));

        $this->selection->expects(self::never())->method('setSelection');
        $this->checkoutSession->expects(self::never())->method('replaceQuote');

        $this->expectException(LocalizedException::class);

        $this->subject->apply(7, 3);
    }
}
