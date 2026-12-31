<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BSales\Test\Unit\Model\CustomerData;

use Magento\Framework\UrlInterface;
use MageOS\B2BSales\Model\BuyingContextOption;
use MageOS\B2BSales\Model\BuyingContextOptions;
use MageOS\B2BSales\Model\CustomerData\BuyingContextSection;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;

class BuyingContextSectionTest extends TestCase
{
    private const APPLY_URL = 'https://example.test/b2b/context/apply';

    private BuyingContextOptions&Stub $options;
    private BuyingContextSection $section;

    protected function setUp(): void
    {
        $this->options = $this->createStub(BuyingContextOptions::class);

        $url = $this->createStub(UrlInterface::class);
        $url->method('getUrl')->willReturn(self::APPLY_URL);

        $this->section = new BuyingContextSection($this->options, $url);
    }

    public function testGuestOrNonMemberGetsEmptyOptions(): void
    {
        $this->options->method('getForCurrentCustomer')->willReturn([]);

        $data = $this->section->getSectionData();

        $this->assertSame([], $data['options']);
        $this->assertSame('', $data['currentValue']);
        $this->assertSame(self::APPLY_URL, $data['applyUrl']);
    }

    public function testMapsPersonalToEmptyValueAndCompanyToIdString(): void
    {
        $this->options->method('getForCurrentCustomer')->willReturn([
            new BuyingContextOption(null, 'Personal', true, false),
            new BuyingContextOption(7, 'Venture Upwards', false, false),
        ]);

        $data = $this->section->getSectionData();

        $this->assertSame(
            [
                ['label' => 'Personal', 'value' => ''],
                ['label' => 'Venture Upwards', 'value' => '7'],
            ],
            $data['options']
        );
    }

    public function testCurrentValueReflectsTheSelectedCompany(): void
    {
        $this->options->method('getForCurrentCustomer')->willReturn([
            new BuyingContextOption(null, 'Personal', true, false),
            new BuyingContextOption(7, 'Venture Upwards', false, true),
        ]);

        $data = $this->section->getSectionData();

        $this->assertSame('7', $data['currentValue']);
    }

    public function testCurrentValueIsEmptyWhenPersonalIsSelected(): void
    {
        $this->options->method('getForCurrentCustomer')->willReturn([
            new BuyingContextOption(null, 'Personal', true, true),
            new BuyingContextOption(7, 'Venture Upwards', false, false),
        ]);

        $data = $this->section->getSectionData();

        $this->assertSame('', $data['currentValue']);
    }
}
