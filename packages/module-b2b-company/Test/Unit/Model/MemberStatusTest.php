<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Test\Unit\Model;

use MageOS\B2BCompany\Model\MemberStatus;
use PHPUnit\Framework\TestCase;

class MemberStatusTest extends TestCase
{
    public function testItMapsStatusValuesToLabels(): void
    {
        self::assertSame('Invited', MemberStatus::toLabel(MemberStatus::INVITED));
        self::assertSame('Active', MemberStatus::toLabel(MemberStatus::ACTIVE));
        self::assertSame('Disabled', MemberStatus::toLabel(MemberStatus::DISABLED));
    }

    public function testItReturnsUnknownForAnUndefinedStatus(): void
    {
        self::assertSame('Unknown', MemberStatus::toLabel(99));
        self::assertFalse(MemberStatus::isValid(99));
        self::assertTrue(MemberStatus::isValid(MemberStatus::INVITED));
    }

    public function testItExposesAllStatuses(): void
    {
        self::assertCount(3, MemberStatus::all());
    }
}
