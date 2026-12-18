<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompanyRolesGraphQl\Test\Unit\Model\Resolver;

use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Api\SearchResultsInterface;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Magento\GraphQl\Model\Query\ContextInterface;
use MageOS\B2BCompanyRoles\Api\CompanyRoleRepositoryInterface;
use MageOS\B2BCompanyRoles\Api\Data\CompanyRoleInterface;
use MageOS\B2BCompanyRolesGraphQl\Model\CompanyRoleFormatter;
use MageOS\B2BCompanyRolesGraphQl\Model\Resolver\CompanyRoles;
use MageOS\B2BCompanyRolesGraphQl\Model\RoleGraphQlAuthorizer;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;

class CompanyRolesTest extends TestCase
{
    private RoleGraphQlAuthorizer&Stub $authorizer;
    private CompanyRoleRepositoryInterface&MockObject $roleRepository;
    private CompanyRoles $resolver;

    protected function setUp(): void
    {
        $this->authorizer = $this->createStub(RoleGraphQlAuthorizer::class);
        $this->authorizer->method('requireCustomerId')->willReturn(42);

        $this->roleRepository = $this->createMock(CompanyRoleRepositoryInterface::class);

        $searchCriteriaBuilder = $this->createStub(SearchCriteriaBuilder::class);
        $searchCriteriaBuilder->method('addFilter')->willReturnSelf();
        $searchCriteriaBuilder->method('create')->willReturn($this->createStub(SearchCriteriaInterface::class));

        $this->resolver = new CompanyRoles(
            $this->authorizer,
            $this->roleRepository,
            $searchCriteriaBuilder,
            new CompanyRoleFormatter()
        );
    }

    public function testItListsTheCompanysRoles(): void
    {
        $results = $this->createStub(SearchResultsInterface::class);
        $results->method('getItems')->willReturn([
            $this->role(1, 'admin', 'Administrator', ['manage_roles']),
            $this->role(2, 'buyer', 'Buyer', ['manage_purchasing']),
        ]);
        $this->roleRepository->expects(self::once())->method('getList')->willReturn($results);

        self::assertSame(
            [
                ['id' => 1, 'code' => 'admin', 'name' => 'Administrator', 'resources' => ['manage_roles']],
                ['id' => 2, 'code' => 'buyer', 'name' => 'Buyer', 'resources' => ['manage_purchasing']],
            ],
            $this->resolve(['companyId' => 7])
        );
    }

    public function testItRequiresACompanyId(): void
    {
        $this->roleRepository->expects(self::never())->method('getList');

        $this->expectException(GraphQlInputException::class);

        $this->resolve([]);
    }

    /**
     * @param array<string, mixed> $args
     * @return array<int, array<string, mixed>>
     */
    private function resolve(array $args): array
    {
        return $this->resolver->resolve(
            $this->createStub(Field::class),
            $this->createStub(ContextInterface::class),
            $this->createStub(ResolveInfo::class),
            null,
            $args
        );
    }

    /**
     * @param string[] $resources
     */
    private function role(int $roleId, string $code, string $name, array $resources): CompanyRoleInterface&Stub
    {
        $role = $this->createStub(CompanyRoleInterface::class);
        $role->method('getRoleId')->willReturn($roleId);
        $role->method('getCode')->willReturn($code);
        $role->method('getName')->willReturn($name);
        $role->method('getResources')->willReturn($resources);

        return $role;
    }
}
