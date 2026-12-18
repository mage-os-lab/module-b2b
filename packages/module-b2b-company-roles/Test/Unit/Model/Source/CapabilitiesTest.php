<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompanyRoles\Test\Unit\Model\Source;

use MageOS\B2BCompanyRoles\Model\CapabilityRegistry;
use MageOS\B2BCompanyRoles\Model\Source\Capabilities;
use PHPUnit\Framework\TestCase;

class CapabilitiesTest extends TestCase
{
    public function testItOffersOneOptionPerDeclaredCapability(): void
    {
        $source = new Capabilities(new CapabilityRegistry([
            'Purchasing' => ['manage_purchasing' => 'Manage purchasing'],
            'Company' => ['manage_site_details' => 'Manage site details'],
        ]));

        self::assertSame(
            [
                ['value' => 'manage_purchasing', 'label' => 'Purchasing — Manage purchasing'],
                ['value' => 'manage_site_details', 'label' => 'Company — Manage site details'],
            ],
            $source->toOptionArray()
        );
    }

    public function testItIsEmptyWhenNoCapabilitiesAreDeclared(): void
    {
        self::assertSame([], (new Capabilities(new CapabilityRegistry()))->toOptionArray());
    }
}
