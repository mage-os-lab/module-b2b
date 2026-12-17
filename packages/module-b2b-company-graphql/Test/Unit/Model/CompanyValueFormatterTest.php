<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompanyGraphQl\Test\Unit\Model;

use MageOS\B2BCompany\Api\Data\CompanyInterface;
use MageOS\B2BCompany\Api\FieldVisibilityInterface;
use MageOS\B2BCompany\Model\FieldVisibility;
use MageOS\B2BCompanyGraphQl\Model\CompanyValueFormatter;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;

class CompanyValueFormatterTest extends TestCase
{
    public function testItKeepsIdentityKeysAndCustomerReadableFields(): void
    {
        $formatter = new CompanyValueFormatter(new FieldVisibility([
            'company' => [
                'name' => FieldVisibilityInterface::TIER_CUSTOMER_READ,
                'email' => FieldVisibilityInterface::TIER_CUSTOMER_READ,
            ],
        ]));

        $company = $this->company(7, 'Acme', 'acme@example.test');
        $result = $formatter->format($company);

        self::assertSame(7, $result['id']);
        self::assertSame(7, $result['model_id']);
        self::assertSame($company, $result['model']);
        self::assertSame('Acme', $result['name']);
        self::assertSame('acme@example.test', $result['email']);
    }

    public function testItStripsAFieldThatIsNotCustomerReadable(): void
    {
        // email is undeclared → default-deny drops it, identity keys are untouched.
        $formatter = new CompanyValueFormatter(new FieldVisibility([
            'company' => ['name' => FieldVisibilityInterface::TIER_CUSTOMER_READ],
        ]));

        $result = $formatter->format($this->company(7, 'Acme', 'acme@example.test'));

        self::assertSame('Acme', $result['name']);
        self::assertArrayNotHasKey('email', $result);
        self::assertSame(7, $result['id']);
    }

    private function company(int $id, string $name, string $email): CompanyInterface&Stub
    {
        $company = $this->createStub(CompanyInterface::class);
        $company->method('getEntityId')->willReturn($id);
        $company->method('getName')->willReturn($name);
        $company->method('getEmail')->willReturn($email);

        return $company;
    }
}
