<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompanyRoles\Test\Unit\Model;

use Magento\Framework\Api\SearchCriteria\CollectionProcessorInterface;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Api\SearchResultsInterfaceFactory;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\Exception\CouldNotSaveException;
use MageOS\B2BCompanyRoles\Model\CompanyRole;
use MageOS\B2BCompanyRoles\Model\CompanyRoleFactory;
use MageOS\B2BCompanyRoles\Model\CompanyRoleRepository;
use MageOS\B2BCompanyRoles\Model\ResourceModel\CompanyRole as CompanyRoleResource;
use MageOS\B2BCompanyRoles\Model\ResourceModel\CompanyRole\CollectionFactory;
use MageOS\B2BCompanyRoles\Model\ResourceModel\RolePermissions;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;

class CompanyRoleRepositoryTest extends TestCase
{
    private CompanyRoleResource&MockObject $resource;
    private RolePermissions&MockObject $rolePermissions;
    private AdapterInterface&MockObject $connection;
    private CompanyRoleRepository $repository;

    protected function setUp(): void
    {
        $this->resource = $this->createMock(CompanyRoleResource::class);
        $this->rolePermissions = $this->createMock(RolePermissions::class);
        $this->connection = $this->createMock(AdapterInterface::class);
        $this->resource->method('getConnection')->willReturn($this->connection);

        $this->repository = new CompanyRoleRepository(
            $this->resource,
            $this->createStub(CompanyRoleFactory::class),
            $this->createStub(CollectionFactory::class),
            $this->createStub(SearchResultsInterfaceFactory::class),
            $this->createStub(CollectionProcessorInterface::class),
            $this->createStub(SearchCriteriaBuilder::class),
            $this->rolePermissions
        );
    }

    public function testItCommitsTheRoleAndItsPermissionsInOneTransaction(): void
    {
        $role = $this->role(roleId: 5, resources: ['manage_purchasing']);

        $this->connection->expects(self::once())->method('beginTransaction');
        $this->resource->expects(self::once())->method('save')->with($role);
        $this->rolePermissions->expects(self::once())->method('save')->with(5, ['manage_purchasing']);
        $this->connection->expects(self::once())->method('commit');
        $this->connection->expects(self::never())->method('rollBack');

        self::assertSame($role, $this->repository->save($role));
    }

    public function testItRollsBackWhenPersistingThePermissionsFails(): void
    {
        $role = $this->role(roleId: 5, resources: ['manage_purchasing']);

        $this->resource->expects(self::once())->method('save')->with($role);
        $this->rolePermissions->expects(self::once())->method('save')
            ->willThrowException(new \RuntimeException('insert failed'));
        $this->connection->expects(self::once())->method('rollBack');
        $this->connection->expects(self::never())->method('commit');

        $this->expectException(CouldNotSaveException::class);

        $this->repository->save($role);
    }

    /**
     * The concrete model, not the interface: the resource's typed
     * save(AbstractModel) only accepts an AbstractModel, which the model is.
     *
     * @param string[] $resources
     */
    private function role(int $roleId, array $resources): CompanyRole&Stub
    {
        $role = $this->createStub(CompanyRole::class);
        $role->method('getRoleId')->willReturn($roleId);
        $role->method('getResources')->willReturn($resources);

        return $role;
    }
}
