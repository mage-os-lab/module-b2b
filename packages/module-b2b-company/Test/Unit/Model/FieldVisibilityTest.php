<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Test\Unit\Model;

use MageOS\B2BCompany\Api\FieldVisibilityInterface;
use MageOS\B2BCompany\Model\FieldVisibility;
use PHPUnit\Framework\TestCase;

class FieldVisibilityTest extends TestCase
{
    /**
     * The two worked examples from issue #8:
     *  - company.approval_notes      admin-only (Lau's "internal approval notes")
     *  - company_address.site_equipment  customer-controlled (Lau's "site equipment")
     */
    private function subject(): FieldVisibility
    {
        return new FieldVisibility([
            'company' => ['approval_notes' => FieldVisibilityInterface::TIER_ADMIN],
            'company_address' => [
                'site_equipment' => [
                    'tier' => FieldVisibilityInterface::TIER_CUSTOMER_WRITE,
                    'permission' => 'manage_site_details',
                ],
            ],
        ]);
    }

    public function testACustomerFieldCanDeclareARequiredCapability(): void
    {
        $visibility = $this->subject();

        self::assertSame(
            'manage_site_details',
            $visibility->getRequiredPermission('company_address', 'site_equipment')
        );
        // A plain field requires no capability — any active member, per the tier.
        self::assertNull($visibility->getRequiredPermission('company', 'approval_notes'));
        self::assertNull($visibility->getRequiredPermission('company', 'undeclared'));
    }

    public function testAnUndeclaredFieldIsAdminOnlyByDefault(): void
    {
        $visibility = $this->subject();

        self::assertSame(FieldVisibilityInterface::TIER_ADMIN, $visibility->getTier('company', 'anything'));
        self::assertFalse($visibility->isReadable('company', 'anything', FieldVisibilityInterface::AUDIENCE_CUSTOMER));
        self::assertFalse($visibility->isWritable('company', 'anything', FieldVisibilityInterface::AUDIENCE_CUSTOMER));
    }

    public function testAdminAudienceSeesAndWritesEverythingIncludingUndeclaredFields(): void
    {
        $visibility = $this->subject();

        self::assertTrue($visibility->isReadable('company', 'approval_notes', FieldVisibilityInterface::AUDIENCE_ADMIN));
        self::assertTrue($visibility->isWritable('company', 'approval_notes', FieldVisibilityInterface::AUDIENCE_ADMIN));
        self::assertTrue($visibility->isReadable('company', 'undeclared', FieldVisibilityInterface::AUDIENCE_ADMIN));
    }

    public function testAdminOnlyFieldIsHiddenFromTheCustomerApi(): void
    {
        $visibility = $this->subject();

        self::assertFalse(
            $visibility->isReadable('company', 'approval_notes', FieldVisibilityInterface::AUDIENCE_CUSTOMER)
        );
        self::assertFalse(
            $visibility->isWritable('company', 'approval_notes', FieldVisibilityInterface::AUDIENCE_CUSTOMER)
        );
    }

    public function testCustomerWriteFieldIsReadableAndWritableByTheCustomer(): void
    {
        $visibility = $this->subject();

        self::assertTrue(
            $visibility->isReadable('company_address', 'site_equipment', FieldVisibilityInterface::AUDIENCE_CUSTOMER)
        );
        self::assertTrue(
            $visibility->isWritable('company_address', 'site_equipment', FieldVisibilityInterface::AUDIENCE_CUSTOMER)
        );
    }

    public function testFilterReadableStripsAdminAndUndeclaredFieldsFromACustomerPayload(): void
    {
        $visibility = $this->subject();

        // Nothing on company is customer-visible, so the customer read is empty.
        $company = ['name' => 'Acme', 'approval_notes' => 'vetted 2026'];
        self::assertSame([], $visibility->filterReadable('company', $company, FieldVisibilityInterface::AUDIENCE_CUSTOMER));

        // Only the declared customer field survives.
        $address = ['site_equipment' => 'forklift', 'internal_flag' => 1];
        self::assertSame(
            ['site_equipment' => 'forklift'],
            $visibility->filterReadable('company_address', $address, FieldVisibilityInterface::AUDIENCE_CUSTOMER)
        );
    }

    public function testFilterWritableRejectsReadOnlyAndAdminFields(): void
    {
        $visibility = new FieldVisibility([
            'company' => [
                'approval_notes' => FieldVisibilityInterface::TIER_ADMIN,
                'display_name' => FieldVisibilityInterface::TIER_CUSTOMER_READ,
                'po_reference' => FieldVisibilityInterface::TIER_CUSTOMER_WRITE,
            ],
        ]);

        $incoming = ['approval_notes' => 'x', 'display_name' => 'y', 'po_reference' => 'z'];

        self::assertSame(
            ['po_reference' => 'z'],
            $visibility->filterWritable('company', $incoming, FieldVisibilityInterface::AUDIENCE_CUSTOMER)
        );
    }
}
