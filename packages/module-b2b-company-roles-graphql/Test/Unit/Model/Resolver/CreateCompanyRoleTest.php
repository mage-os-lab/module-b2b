<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompanyRolesGraphQl\Test\Unit\Model\Resolver;

use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlAuthorizationException;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Magento\GraphQl\Model\Query\ContextInterface;
use MageOS\B2BCompany\Model\BaseRolePermissions;
use MageOS\B2BCompanyRoles\Api\CompanyRoleRepositoryInterface;
use MageOS\B2BCompanyRoles\Api\Data\CompanyRoleInterface;
use MageOS\B2BCompanyRoles\Api\Data\CompanyRoleInterfaceFactory;
use MageOS\B2BCompanyRoles\Model\CapabilityRegistry;
use MageOS\B2BCompanyRolesGraphQl\Model\CompanyRoleFormatter;
use MageOS\B2BCompanyRolesGraphQl\Model\ResourceValidator;
use MageOS\B2BCompanyRolesGraphQl\Model\Resolver\CreateCompanyRole;
use MageOS\B2BCompanyRolesGraphQl\Model\RoleGraphQlAuthorizer;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;

class CreateCompanyRoleTest extends TestCase
{
    private RoleGraphQlAuthorizer&Stub $authorizer;
    private CompanyRoleRepositoryInterface&MockObject $roleRepository;
    private CompanyRoleInterfaceFactory&MockObject $roleFactory;
    private CreateCompanyRole $resolver;

    protected function setUp(): void
    {
        $this->authorizer = $this->createStub(RoleGraphQlAuthorizer::class);
        $this->authorizer->method('requireCustomerId')->willReturn(42);

        $this->roleRepository = $this->createMock(CompanyRoleRepositoryInterface::class);
        $this->roleFactory = $this->createMock(CompanyRoleInterfaceFactory::class);

        $this->resolver = new CreateCompanyRole(
            $this->authorizer,
            $this->roleRepository,
            $this->roleFactory,
            new ResourceValidator(new CapabilityRegistry([
                'Purchasing' => ['manage_purchasing' => 'Manage purchasing'],
            ])),
            new CompanyRoleFormatter(),
            new BaseRolePermissions()
        );
    }

    public function testItCreatesACompanyScopedRole(): void
    {
        $this->roleRepository->method('getByCode')->with(7, 'approver')->willReturn(null);

        $role = $this->role(roleId: 9, code: 'approver', name: 'Approver', resources: ['manage_purchasing']);
        $this->roleFactory->expects(self::once())->method('create')->willReturn($role);
        $this->roleRepository->expects(self::once())->method('save')->with($role)->willReturn($role);

        $result = $this->resolve([
            'company_id' => 7,
            'code' => 'approver',
            'name' => 'Approver',
            'resources' => ['manage_purchasing'],
        ]);

        self::assertSame(
            ['id' => 9, 'code' => 'approver', 'name' => 'Approver', 'resources' => ['manage_purchasing']],
            $result
        );
    }

    public function testItRejectsADuplicateCodeWithinTheCompany(): void
    {
        $this->roleRepository->method('getByCode')->willReturn($this->createStub(CompanyRoleInterface::class));
        $this->roleFactory->expects(self::never())->method('create');
        $this->roleRepository->expects(self::never())->method('save');

        $this->expectException(GraphQlInputException::class);

        $this->resolve(['company_id' => 7, 'code' => 'approver', 'name' => 'Approver']);
    }

    public function testItRejectsAnUndeclaredCapability(): void
    {
        $this->roleFactory->expects(self::never())->method('create');
        $this->roleRepository->expects(self::never())->method('save');

        $this->expectException(GraphQlInputException::class);

        $this->resolve([
            'company_id' => 7,
            'code' => 'approver',
            'name' => 'Approver',
            'resources' => ['not_a_capability'],
        ]);
    }

    public function testItRejectsAReservedBaseCode(): void
    {
        // A base code (admin, buyer) is built-in; a custom role must not reuse it.
        $this->roleRepository->expects(self::never())->method('getByCode');
        $this->roleFactory->expects(self::never())->method('create');
        $this->roleRepository->expects(self::never())->method('save');

        $this->expectException(GraphQlInputException::class);

        $this->resolve([
            'company_id' => 7,
            'code' => 'buyer',
            'name' => 'Buyer',
            'resources' => ['manage_purchasing'],
        ]);
    }

    public function testItRejectsACallerWithoutManageRoles(): void
    {
        $this->authorizer->method('assertCanManage')
            ->willThrowException(new GraphQlAuthorizationException(__('nope')));
        $this->roleFactory->expects(self::never())->method('create');
        $this->roleRepository->expects(self::never())->method('save');

        $this->expectException(GraphQlAuthorizationException::class);

        $this->resolve(['company_id' => 7, 'code' => 'approver', 'name' => 'Approver']);
    }

    public function testItRequiresCompanyCodeAndName(): void
    {
        $this->roleFactory->expects(self::never())->method('create');
        $this->roleRepository->expects(self::never())->method('save');

        $this->expectException(GraphQlInputException::class);

        $this->resolve(['company_id' => 7, 'code' => '', 'name' => 'Buyer']);
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    private function resolve(array $input): array
    {
        return $this->resolver->resolve(
            $this->createStub(Field::class),
            $this->createStub(ContextInterface::class),
            $this->createStub(ResolveInfo::class),
            null,
            ['input' => $input]
        );
    }

    /**
     * @param string[] $resources
     */
    private function role(int $roleId, string $code, string $name, array $resources): CompanyRoleInterface&Stub
    {
        $role = $this->createStub(CompanyRoleInterface::class);
        $role->method('setCompanyId')->willReturnSelf();
        $role->method('setCode')->willReturnSelf();
        $role->method('setName')->willReturnSelf();
        $role->method('setResources')->willReturnSelf();
        $role->method('getRoleId')->willReturn($roleId);
        $role->method('getCode')->willReturn($code);
        $role->method('getName')->willReturn($name);
        $role->method('getResources')->willReturn($resources);

        return $role;
    }
}
