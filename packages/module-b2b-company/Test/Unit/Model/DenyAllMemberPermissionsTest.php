<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Test\Unit\Model;

use MageOS\B2BCompany\Model\DenyAllMemberPermissions;
use PHPUnit\Framework\TestCase;

class DenyAllMemberPermissionsTest extends TestCase
{
    public function testItGrantsNothing(): void
    {
        $resolver = new DenyAllMemberPermissions();

        self::assertFalse($resolver->isAllowed(1, 1, 'manage_purchasing'));
        self::assertFalse($resolver->isAllowed(42, 7, 'anything'));
    }
}
