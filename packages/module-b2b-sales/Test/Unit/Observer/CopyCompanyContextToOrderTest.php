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
use Magento\Framework\Exception\NoSuchEntityException;
use MageOS\B2BCompany\Api\CompanyRepositoryInterface;
use MageOS\B2BCompany\Api\CompanyUnitRepositoryInterface;
use MageOS\B2BCompany\Api\Data\CompanyInterface;
use MageOS\B2BCompany\Api\Data\CompanyUnitInterface;
use MageOS\B2BSales\Observer\CopyCompanyContextToOrder;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class CopyCompanyContextToOrderTest extends TestCase
{
    private CompanyRepositoryInterface&MockObject $companyRepository;
    private CompanyUnitRepositoryInterface&MockObject $unitRepository;
    private CopyCompanyContextToOrder $observer;

    protected function setUp(): void
    {
        $this->companyRepository = $this->createMock(CompanyRepositoryInterface::class);
        $this->unitRepository = $this->createMock(CompanyUnitRepositoryInterface::class);
        $this->observer = new CopyCompanyContextToOrder($this->companyRepository, $this->unitRepository);
    }

    public function testItCopiesTheContextAndSnapshotsOntoThePurchaseOrder(): void
    {
        $quote = new DataObject(['company_id' => 7, 'company_unit_id' => 3, 'company_member_id' => 42]);
        $order = $this->order('purchaseorder');

        $this->companyRepository->expects(self::once())->method('get')->with(7)
            ->willReturn($this->company('Acme Inc', 'net_30'));
        $this->unitRepository->expects(self::once())->method('get')->with(3)->willReturn($this->unit('HQ'));

        $this->observer->execute($this->observerFor($quote, $order));

        self::assertSame(7, $order->getData('company_id'));
        self::assertSame(3, $order->getData('company_unit_id'));
        self::assertSame(42, $order->getData('company_member_id'));
        self::assertSame('Acme Inc', $order->getData('company_name'));
        self::assertSame('HQ', $order->getData('company_unit_name'));
        self::assertSame('net_30', $order->getData('payment_terms'));
    }

    public function testItRecordsPaymentTermsOnlyForPurchaseOrders(): void
    {
        $quote = new DataObject(['company_id' => 7, 'company_unit_id' => 3]);
        $order = $this->order('checkmo');

        $this->companyRepository->expects(self::once())->method('get')->with(7)
            ->willReturn($this->company('Acme Inc', 'net_30'));
        $this->unitRepository->expects(self::once())->method('get')->with(3)->willReturn($this->unit('HQ'));

        $this->observer->execute($this->observerFor($quote, $order));

        // The context is still stamped; only the terms are withheld on a non-PO order.
        self::assertSame('Acme Inc', $order->getData('company_name'));
        self::assertSame('HQ', $order->getData('company_unit_name'));
        self::assertNull($order->getData('payment_terms'));
    }

    public function testUnitTermsOverrideTheCompanyTermsOnAPurchaseOrder(): void
    {
        $quote = new DataObject(['company_id' => 7, 'company_unit_id' => 3]);
        $order = $this->order('purchaseorder');

        $this->companyRepository->expects(self::once())->method('get')
            ->willReturn($this->company('Acme Inc', 'net_30'));
        $this->unitRepository->expects(self::once())->method('get')->willReturn($this->unit('HQ', 'net_60'));

        $this->observer->execute($this->observerFor($quote, $order));

        self::assertSame('net_60', $order->getData('payment_terms'));
    }

    public function testAUnitWithoutTermsInheritsTheCompanyTermsOnAPurchaseOrder(): void
    {
        $quote = new DataObject(['company_id' => 7, 'company_unit_id' => 3]);
        $order = $this->order('purchaseorder');

        $this->companyRepository->expects(self::once())->method('get')
            ->willReturn($this->company('Acme Inc', 'net_30'));
        // Unit terms blank → inherit the company's.
        $this->unitRepository->expects(self::once())->method('get')->willReturn($this->unit('HQ', '  '));

        $this->observer->execute($this->observerFor($quote, $order));

        self::assertSame('net_30', $order->getData('payment_terms'));
    }

    public function testItLeavesAPersonalOrderUntouched(): void
    {
        $quote = new DataObject(['company_id' => null]);
        $order = $this->order('purchaseorder');

        $this->companyRepository->expects(self::never())->method('get');
        $this->unitRepository->expects(self::never())->method('get');

        $this->observer->execute($this->observerFor($quote, $order));

        self::assertNull($order->getData('company_id'));
        self::assertNull($order->getData('company_name'));
        self::assertNull($order->getData('company_unit_name'));
        self::assertNull($order->getData('payment_terms'));
    }

    public function testItStillSnapshotsTheUnitWhenTheCompanyIsGone(): void
    {
        $quote = new DataObject(['company_id' => 7, 'company_unit_id' => 3, 'company_member_id' => 42]);
        $order = $this->order('purchaseorder');

        $this->companyRepository->expects(self::once())->method('get')
            ->willThrowException(new NoSuchEntityException(__('gone')));
        $this->unitRepository->expects(self::once())->method('get')->with(3)->willReturn($this->unit('HQ', 'net_45'));

        $this->observer->execute($this->observerFor($quote, $order));

        self::assertSame(7, $order->getData('company_id'));
        self::assertSame(3, $order->getData('company_unit_id'));
        self::assertNull($order->getData('company_name'));
        self::assertSame('HQ', $order->getData('company_unit_name'));
        // The unit's own terms still apply even though the company is unreadable.
        self::assertSame('net_45', $order->getData('payment_terms'));
    }

    public function testItKeepsTheUnitIdButSkipsTheNameWhenTheUnitIsGone(): void
    {
        $quote = new DataObject(['company_id' => 7, 'company_unit_id' => 3, 'company_member_id' => 42]);
        $order = $this->order('purchaseorder');

        $this->companyRepository->expects(self::once())->method('get')->with(7)
            ->willReturn($this->company('Acme Inc', 'net_30'));
        $this->unitRepository->expects(self::once())->method('get')->with(3)
            ->willThrowException(new NoSuchEntityException(__('gone')));

        $this->observer->execute($this->observerFor($quote, $order));

        self::assertSame(3, $order->getData('company_unit_id'));
        self::assertSame('Acme Inc', $order->getData('company_name'));
        self::assertNull($order->getData('company_unit_name'));
        // Unit unreadable → fall back to the company's terms.
        self::assertSame('net_30', $order->getData('payment_terms'));
    }

    private function company(string $name, ?string $terms = null): CompanyInterface
    {
        $company = $this->createStub(CompanyInterface::class);
        $company->method('getName')->willReturn($name);
        $company->method('getPaymentTerms')->willReturn($terms);

        return $company;
    }

    private function unit(string $name, ?string $terms = null): CompanyUnitInterface
    {
        $unit = $this->createStub(CompanyUnitInterface::class);
        $unit->method('getName')->willReturn($name);
        $unit->method('getPaymentTerms')->willReturn($terms);

        return $unit;
    }

    private function order(?string $paymentMethod = null): DataObject
    {
        $data = [];
        if ($paymentMethod !== null) {
            $data['payment'] = new DataObject(['method' => $paymentMethod]);
        }

        return new DataObject($data);
    }

    private function observerFor(DataObject $quote, DataObject $order): Observer
    {
        return new Observer(['event' => new Event(['quote' => $quote, 'order' => $order])]);
    }
}
