<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompanyRoles\Test\Unit\Model;

use MageOS\B2BCompanyRoles\Model\CapabilityRegistry;
use PHPUnit\Framework\TestCase;

class CapabilityRegistryTest extends TestCase
{
    private function registry(): CapabilityRegistry
    {
        return new CapabilityRegistry([
            'Purchasing' => ['manage_purchasing' => 'Manage purchasing'],
            'Orders' => ['approve_order' => 'Approve orders'],
        ]);
    }

    public function testGetFlatQualifiesLabelsWithTheirGroup(): void
    {
        self::assertSame(
            [
                'manage_purchasing' => 'Purchasing — Manage purchasing',
                'approve_order' => 'Orders — Approve orders',
            ],
            $this->registry()->getFlat()
        );
    }

    public function testGetGroupsReturnsTheGroupedStructure(): void
    {
        self::assertSame(
            ['Purchasing', 'Orders'],
            array_keys($this->registry()->getGroups())
        );
    }

    public function testHasReportsDeclaredTokensOnly(): void
    {
        $registry = $this->registry();

        self::assertTrue($registry->has('manage_purchasing'));
        self::assertFalse($registry->has('not_a_token'));
    }
}
