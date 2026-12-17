<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompanyGraphQl\Test\Unit\Model;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use MageOS\B2BCompanyGraphQl\Model\CustomAttributeWriter;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;

class CustomAttributeWriterTest extends TestCase
{
    public function testItUpdatesOnlyTheTargetedColumnOnTheTargetedRow(): void
    {
        $connection = $this->createMock(AdapterInterface::class);
        $connection->expects(self::once())
            ->method('update')
            ->with('company', ['po_reference' => 'PO-NEW'], ['entity_id = ?' => 7]);

        $writer = new CustomAttributeWriter($this->resourceConnection($connection));
        $writer->write(7, 'po_reference', 'PO-NEW');
    }

    public function testItRefusesAColumnItDoesNotOwn(): void
    {
        $connection = $this->createMock(AdapterInterface::class);
        // An unknown column must never reach the connection.
        $connection->expects(self::never())->method('update');

        $writer = new CustomAttributeWriter($this->resourceConnection($connection));

        $this->expectException(\InvalidArgumentException::class);
        $writer->write(7, 'name', 'injected');
    }

    private function resourceConnection(AdapterInterface&MockObject $connection): ResourceConnection&Stub
    {
        $resourceConnection = $this->createStub(ResourceConnection::class);
        $resourceConnection->method('getConnection')->willReturn($connection);
        $resourceConnection->method('getTableName')->willReturnArgument(0);

        return $resourceConnection;
    }
}
