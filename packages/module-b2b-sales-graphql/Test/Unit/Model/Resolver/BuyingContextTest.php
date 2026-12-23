<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BSalesGraphQl\Test\Unit\Model\Resolver;

use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Magento\Quote\Api\Data\CartInterface;
use MageOS\B2BSales\Api\BuyingContextManagementInterface;
use MageOS\B2BSales\Api\Data\BuyingContextInterface;
use MageOS\B2BSalesGraphQl\Model\BuyingContextFormatter;
use MageOS\B2BSalesGraphQl\Model\Resolver\BuyingContext;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class BuyingContextTest extends TestCase
{
    private BuyingContextManagementInterface&MockObject $management;
    private BuyingContext $resolver;

    protected function setUp(): void
    {
        $this->management = $this->createMock(BuyingContextManagementInterface::class);

        $formatter = $this->createStub(BuyingContextFormatter::class);
        $formatter->method('format')->willReturn(['is_personal' => true]);

        $this->resolver = new BuyingContext($this->management, $formatter);
    }

    public function testItResolvesTheContextOfTheCartModel(): void
    {
        $cart = $this->createStub(CartInterface::class);
        $buyingContext = $this->createStub(BuyingContextInterface::class);
        $this->management->expects(self::once())->method('getContext')->with($cart)->willReturn($buyingContext);

        $result = $this->resolver->resolve(
            $this->createStub(Field::class),
            null,
            $this->createStub(ResolveInfo::class),
            ['model' => $cart]
        );

        self::assertSame(['is_personal' => true], $result);
    }

    public function testItRejectsAValueWithoutACartModel(): void
    {
        $this->management->expects(self::never())->method('getContext');

        $this->expectException(GraphQlInputException::class);

        $this->resolver->resolve(
            $this->createStub(Field::class),
            null,
            $this->createStub(ResolveInfo::class),
            []
        );
    }
}
