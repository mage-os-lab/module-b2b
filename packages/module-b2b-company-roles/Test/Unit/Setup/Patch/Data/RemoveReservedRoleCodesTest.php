<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompanyRoles\Test\Unit\Setup\Patch\Data;

use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Select;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use MageOS\B2BCompany\Model\BaseRolePermissions;
use MageOS\B2BCompanyRoles\Setup\Patch\Data\RemoveReservedRoleCodes;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;

class RemoveReservedRoleCodesTest extends TestCase
{
    private AdapterInterface&MockObject $connection;
    private RemoveReservedRoleCodes $patch;

    protected function setUp(): void
    {
        $select = $this->createStub(Select::class);
        $select->method('from')->willReturnSelf();
        $select->method('where')->willReturnSelf();

        $this->connection = $this->createMock(AdapterInterface::class);
        $this->connection->method('select')->willReturn($select);

        $setup = $this->createStub(ModuleDataSetupInterface::class);
        $setup->method('getConnection')->willReturn($this->connection);
        $setup->method('getTable')->willReturnArgument(0);

        $this->patch = new RemoveReservedRoleCodes($setup, new BaseRolePermissions());
    }

    public function testItDeletesOnlyTheExactlyCasedBaseCodes(): void
    {
        // The case-insensitive column returns case variants too; only the literal
        // base codes are reserved, so `Buyer`/`Approver` must survive.
        $this->connection->method('fetchPairs')->willReturn([
            1 => 'buyer',
            2 => 'Buyer',
            3 => 'admin',
            4 => 'Approver',
        ]);

        $this->connection->expects(self::once())->method('delete')
            ->with('company_role', ['role_id IN (?)' => [1, 3]]);

        $this->patch->apply();
    }

    public function testItDeletesNothingWhenNoExactBaseCodeExists(): void
    {
        $this->connection->method('fetchPairs')->willReturn([2 => 'Buyer']);

        $this->connection->expects(self::never())->method('delete');

        $this->patch->apply();
    }
}
