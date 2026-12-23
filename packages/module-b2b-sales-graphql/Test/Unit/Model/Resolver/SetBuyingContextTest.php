<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BSalesGraphQl\Test\Unit\Model\Resolver;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlAuthorizationException;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Exception\GraphQlNoSuchEntityException;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Magento\GraphQl\Model\Query\ContextExtensionInterface;
use Magento\GraphQl\Model\Query\ContextInterface;
use Magento\Quote\Model\Quote;
use Magento\Store\Api\Data\StoreInterface;
use Magento\QuoteGraphQl\Model\Cart\GetCartForUser;
use MageOS\B2BSales\Api\BuyingContextManagementInterface;
use MageOS\B2BSales\Api\Data\BuyingContextInterface;
use MageOS\B2BSalesGraphQl\Model\BuyingContextFormatter;
use MageOS\B2BSalesGraphQl\Model\Resolver\SetBuyingContext;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;

class SetBuyingContextTest extends TestCase
{
    private GetCartForUser&MockObject $getCartForUser;
    private BuyingContextManagementInterface&MockObject $management;
    private SetBuyingContext $resolver;

    protected function setUp(): void
    {
        $this->getCartForUser = $this->createMock(GetCartForUser::class);
        $this->management = $this->createMock(BuyingContextManagementInterface::class);

        $formatter = $this->createStub(BuyingContextFormatter::class);
        $formatter->method('format')->willReturn(['is_personal' => false, 'company_id' => 7]);

        $this->resolver = new SetBuyingContext($this->getCartForUser, $this->management, $formatter);
    }

    public function testItRejectsAGuest(): void
    {
        $this->getCartForUser->expects(self::never())->method('execute');
        $this->management->expects(self::never())->method('setContext');

        $this->expectException(GraphQlAuthorizationException::class);

        $this->resolve($this->context(isCustomer: false), ['cart_id' => 'abc', 'company_id' => 7]);
    }

    public function testItRequiresACartId(): void
    {
        $this->getCartForUser->expects(self::never())->method('execute');
        $this->management->expects(self::never())->method('setContext');

        $this->expectException(GraphQlInputException::class);

        $this->resolve($this->context(isCustomer: true), ['company_id' => 7]);
    }

    public function testItSwitchesToACompanyContextAndReturnsTheRepricedCart(): void
    {
        $cart = $this->createStub(Quote::class);
        $this->getCartForUser->expects(self::once())->method('execute')
            ->with('mask123', 42, 1)->willReturn($cart);

        $buyingContext = $this->createStub(BuyingContextInterface::class);
        $this->management->expects(self::once())->method('setContext')
            ->with($cart, 7, 3)->willReturn($buyingContext);

        $result = $this->resolve(
            $this->context(isCustomer: true, userId: 42, storeId: 1),
            ['cart_id' => 'mask123', 'company_id' => 7, 'company_unit_id' => 3]
        );

        self::assertSame($cart, $result['cart']['model']);
        self::assertSame(['is_personal' => false, 'company_id' => 7], $result['buying_context']);
    }

    public function testItSwitchesToPersonalWhenNoCompanyIsGiven(): void
    {
        $cart = $this->createStub(Quote::class);
        $this->getCartForUser->expects(self::once())->method('execute')->willReturn($cart);
        $this->management->expects(self::once())->method('setContext')
            ->with($cart, null, null)->willReturn($this->createStub(BuyingContextInterface::class));

        $this->resolve($this->context(isCustomer: true), ['cart_id' => 'mask123']);
    }

    public function testItTranslatesADomainRejectionToAnInputException(): void
    {
        $this->getCartForUser->expects(self::once())->method('execute')->willReturn($this->createStub(Quote::class));
        $this->management->expects(self::once())->method('setContext')
            ->willThrowException(new LocalizedException(__('You are not an active member of this company.')));

        $this->expectException(GraphQlInputException::class);

        $this->resolve($this->context(isCustomer: true), ['cart_id' => 'mask123', 'company_id' => 7]);
    }

    public function testItTranslatesAMissingEntityToNoSuchEntity(): void
    {
        $this->getCartForUser->expects(self::once())->method('execute')->willReturn($this->createStub(Quote::class));
        $this->management->expects(self::once())->method('setContext')
            ->willThrowException(new NoSuchEntityException(__('No such company.')));

        $this->expectException(GraphQlNoSuchEntityException::class);

        $this->resolve($this->context(isCustomer: true), ['cart_id' => 'mask123', 'company_id' => 99]);
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    private function resolve(ContextInterface $context, array $input): array
    {
        return $this->resolver->resolve(
            $this->createStub(Field::class),
            $context,
            $this->createStub(ResolveInfo::class),
            null,
            ['input' => $input]
        );
    }

    private function context(bool $isCustomer, int $userId = 0, int $storeId = 1): ContextInterface&Stub
    {
        $store = $this->createStub(StoreInterface::class);
        $store->method('getId')->willReturn($storeId);

        $extension = $this->createStub(ContextExtensionInterface::class);
        $extension->method('getIsCustomer')->willReturn($isCustomer);
        $extension->method('getStore')->willReturn($store);

        $context = $this->createStub(ContextInterface::class);
        $context->method('getExtensionAttributes')->willReturn($extension);
        $context->method('getUserId')->willReturn($userId);

        return $context;
    }
}
