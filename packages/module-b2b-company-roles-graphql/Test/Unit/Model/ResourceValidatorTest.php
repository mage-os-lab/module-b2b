<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompanyRolesGraphQl\Test\Unit\Model;

use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use MageOS\B2BCompanyRoles\Model\CapabilityRegistry;
use MageOS\B2BCompanyRolesGraphQl\Model\ResourceValidator;
use PHPUnit\Framework\TestCase;

class ResourceValidatorTest extends TestCase
{
    private function validator(): ResourceValidator
    {
        return new ResourceValidator(new CapabilityRegistry([
            'Purchasing' => ['manage_purchasing' => 'Manage purchasing'],
            'Administration' => ['manage_roles' => 'Manage roles'],
        ]));
    }

    public function testItPassesDeclaredTokensDroppingBlanksAndDuplicates(): void
    {
        self::assertSame(
            ['manage_purchasing', 'manage_roles'],
            $this->validator()->validate(['manage_purchasing', '', 'manage_roles', 'manage_purchasing'])
        );
    }

    public function testItRejectsAnUndeclaredToken(): void
    {
        $this->expectException(GraphQlInputException::class);

        $this->validator()->validate(['not_a_capability']);
    }

    public function testItAcceptsAnEmptySet(): void
    {
        self::assertSame([], $this->validator()->validate([]));
    }
}
