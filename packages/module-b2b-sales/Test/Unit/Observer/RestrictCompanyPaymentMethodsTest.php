<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BSales\Test\Unit\Observer;

use Magento\Framework\DataObject;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Magento\Payment\Model\MethodInterface;
use Magento\Quote\Model\Quote;
use MageOS\B2BCompany\Api\CompanyPaymentMethodManagementInterface;
use MageOS\B2BSales\Observer\RestrictCompanyPaymentMethods;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class RestrictCompanyPaymentMethodsTest extends TestCase
{
    private CompanyPaymentMethodManagementInterface&MockObject $paymentMethods;
    private RestrictCompanyPaymentMethods $observer;

    protected function setUp(): void
    {
        $this->paymentMethods = $this->createMock(CompanyPaymentMethodManagementInterface::class);
        $this->observer = new RestrictCompanyPaymentMethods($this->paymentMethods);
    }

    public function testItDisablesAMethodNotInTheCompanyAllowList(): void
    {
        $this->paymentMethods->expects(self::once())->method('getAllowedMethodCodes')
            ->with(7, null)->willReturn(['purchaseorder']);

        $result = new DataObject(['is_available' => true]);
        $this->observer->execute($this->event(companyId: 7, result: $result, methodCode: 'checkmo'));

        self::assertFalse($result->getData('is_available'));
    }

    public function testItKeepsAMethodThatIsInTheAllowList(): void
    {
        $this->paymentMethods->expects(self::once())->method('getAllowedMethodCodes')
            ->with(7, null)->willReturn(['purchaseorder', 'checkmo']);

        $result = new DataObject(['is_available' => true]);
        $this->observer->execute($this->event(companyId: 7, result: $result, methodCode: 'checkmo'));

        self::assertTrue($result->getData('is_available'));
    }

    public function testItLeavesAPersonalCartUnrestricted(): void
    {
        $this->paymentMethods->expects(self::never())->method('getAllowedMethodCodes');

        $result = new DataObject(['is_available' => true]);
        $this->observer->execute($this->event(companyId: 0, result: $result, methodCode: 'checkmo'));

        self::assertTrue($result->getData('is_available'));
    }

    public function testItDoesNotRestrictWhenTheCompanyHasNoAllowList(): void
    {
        $this->paymentMethods->expects(self::once())->method('getAllowedMethodCodes')
            ->with(7, null)->willReturn([]);

        $result = new DataObject(['is_available' => true]);
        $this->observer->execute($this->event(companyId: 7, result: $result, methodCode: 'checkmo'));

        self::assertTrue($result->getData('is_available'));
    }

    public function testItResolvesTheAllowListForTheCartUnit(): void
    {
        $this->paymentMethods->expects(self::once())->method('getAllowedMethodCodes')
            ->with(7, 4)->willReturn(['banktransfer']);

        $result = new DataObject(['is_available' => true]);
        $this->observer->execute($this->event(companyId: 7, result: $result, methodCode: 'checkmo', unitId: 4));

        self::assertFalse($result->getData('is_available'));
    }

    public function testItLeavesAnAlreadyUnavailableMethodAlone(): void
    {
        $this->paymentMethods->expects(self::never())->method('getAllowedMethodCodes');

        $result = new DataObject(['is_available' => false]);
        $this->observer->execute($this->event(companyId: 7, result: $result, methodCode: 'checkmo'));

        self::assertFalse($result->getData('is_available'));
    }

    private function event(int $companyId, DataObject $result, string $methodCode, ?int $unitId = null): Observer
    {
        $quote = $this->createStub(Quote::class);
        $quote->method('getData')->willReturnCallback(
            fn (string $key): mixed => match ($key) {
                'company_id' => $companyId === 0 ? null : $companyId,
                'company_unit_id' => $unitId,
                default => null,
            }
        );

        $method = $this->createStub(MethodInterface::class);
        $method->method('getCode')->willReturn($methodCode);

        $event = new Event(['quote' => $quote, 'result' => $result, 'method_instance' => $method]);

        return new Observer(['event' => $event]);
    }
}
