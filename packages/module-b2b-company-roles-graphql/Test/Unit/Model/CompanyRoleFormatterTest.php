<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompanyRolesGraphQl\Test\Unit\Model;

use MageOS\B2BCompanyRoles\Api\Data\CompanyRoleInterface;
use MageOS\B2BCompanyRolesGraphQl\Model\CompanyRoleFormatter;
use PHPUnit\Framework\TestCase;

class CompanyRoleFormatterTest extends TestCase
{
    public function testItShapesTheRoleIntoTheGraphQlValue(): void
    {
        $role = $this->createStub(CompanyRoleInterface::class);
        $role->method('getRoleId')->willReturn(5);
        $role->method('getCode')->willReturn('buyer');
        $role->method('getName')->willReturn('Buyer');
        $role->method('getResources')->willReturn(['manage_purchasing', 'approve_order']);

        self::assertSame(
            [
                'id' => 5,
                'code' => 'buyer',
                'name' => 'Buyer',
                'resources' => ['manage_purchasing', 'approve_order'],
            ],
            (new CompanyRoleFormatter())->format($role)
        );
    }
}
