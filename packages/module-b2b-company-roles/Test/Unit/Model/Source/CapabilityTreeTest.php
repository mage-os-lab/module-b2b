<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompanyRoles\Test\Unit\Model\Source;

use MageOS\B2BCompanyRoles\Model\CapabilityRegistry;
use MageOS\B2BCompanyRoles\Model\Source\CapabilityTree;
use PHPUnit\Framework\TestCase;

class CapabilityTreeTest extends TestCase
{
    public function testItNestsTokensUnderTheirGroupAsOptgroups(): void
    {
        $source = new CapabilityTree(new CapabilityRegistry([
            'Purchasing' => ['manage_purchasing' => 'Manage purchasing'],
            'Orders' => ['approve_order' => 'Approve orders', 'cancel_order' => 'Cancel orders'],
        ]));

        self::assertSame(
            [
                [
                    'label' => 'Purchasing',
                    'value' => [
                        ['value' => 'manage_purchasing', 'label' => 'Manage purchasing'],
                    ],
                ],
                [
                    'label' => 'Orders',
                    'value' => [
                        ['value' => 'approve_order', 'label' => 'Approve orders'],
                        ['value' => 'cancel_order', 'label' => 'Cancel orders'],
                    ],
                ],
            ],
            $source->toOptionArray()
        );
    }

    public function testItIsEmptyWhenNoCapabilitiesAreDeclared(): void
    {
        self::assertSame([], (new CapabilityTree(new CapabilityRegistry()))->toOptionArray());
    }
}
