<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BSales\Test\Unit\Plugin;

use Magento\Customer\Model\Session as CustomerSession;
use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Model\Quote;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use MageOS\B2BSales\Api\BuyingContextManagementInterface;
use MageOS\B2BSales\Model\Session\BuyingContextSelection;
use MageOS\B2BSales\Plugin\LoadSelectedOptionCart;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;

class LoadSelectedOptionCartTest extends TestCase
{
    private BuyingContextSelection&Stub $selection;
    private BuyingContextManagementInterface&MockObject $management;
    private CustomerSession&Stub $customerSession;
    private CartRepositoryInterface&Stub $subjectRepo;
    private LoadSelectedOptionCart $plugin;

    protected function setUp(): void
    {
        $this->selection = $this->createStub(BuyingContextSelection::class);
        $this->management = $this->createMock(BuyingContextManagementInterface::class);
        $this->customerSession = $this->createStub(CustomerSession::class);
        $this->subjectRepo = $this->createStub(CartRepositoryInterface::class);

        $store = $this->createStub(StoreInterface::class);
        $store->method('getId')->willReturn(1);
        $storeManager = $this->createStub(StoreManagerInterface::class);
        $storeManager->method('getStore')->willReturn($store);

        $this->plugin = new LoadSelectedOptionCart(
            $this->selection,
            $this->management,
            $storeManager,
            $this->customerSession
        );
    }

    public function testItDefersToNativeWhenNoSelection(): void
    {
        $this->selection->method('hasSelection')->willReturn(false);
        $this->management->expects(self::never())->method('getCartForContext');

        $native = $this->createStub(Quote::class);
        $result = $this->plugin->aroundGetActiveForCustomer(
            $this->subjectRepo,
            fn ($id, $s = []) => $native,
            42
        );

        self::assertSame($native, $result);
    }

    public function testItDefersToNativeForADifferentCustomer(): void
    {
        $this->selection->method('hasSelection')->willReturn(true);
        $this->customerSession->method('getCustomerId')->willReturn(99);
        $this->management->expects(self::never())->method('getCartForContext');

        $native = $this->createStub(Quote::class);
        $result = $this->plugin->aroundGetActiveForCustomer($this->subjectRepo, fn ($id, $s = []) => $native, 42);

        self::assertSame($native, $result);
    }

    public function testItReturnsTheSelectedOptionCart(): void
    {
        $this->selection->method('hasSelection')->willReturn(true);
        $this->selection->method('getCompanyId')->willReturn(7);
        $this->selection->method('getUnitId')->willReturn(3);
        $this->customerSession->method('getCustomerId')->willReturn(42);

        $optionCart = $this->createStub(Quote::class);
        $this->management->expects(self::once())->method('getCartForContext')
            ->with(42, 1, 7, 3)->willReturn($optionCart);

        $result = $this->plugin->aroundGetActiveForCustomer(
            $this->subjectRepo,
            fn ($id, $s = []) => self::fail('native should not be called'),
            42
        );

        self::assertSame($optionCart, $result);
    }

    public function testItFallsBackToNativeWhenTheSelectionIsNoLongerValid(): void
    {
        $this->selection->method('hasSelection')->willReturn(true);
        $this->customerSession->method('getCustomerId')->willReturn(42);
        $this->management->expects(self::once())->method('getCartForContext')
            ->willThrowException(new LocalizedException(__('You are not an active member of this company.')));

        $native = $this->createStub(Quote::class);
        $result = $this->plugin->aroundGetActiveForCustomer($this->subjectRepo, fn ($id, $s = []) => $native, 42);

        self::assertSame($native, $result);
    }
}
