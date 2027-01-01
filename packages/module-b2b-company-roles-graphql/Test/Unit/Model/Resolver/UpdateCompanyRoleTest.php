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
use MageOS\B2BCompanyRoles\Model\CapabilityRegistry;
use MageOS\B2BCompanyRolesGraphQl\Model\CompanyRoleFormatter;
use MageOS\B2BCompanyRolesGraphQl\Model\ResourceValidator;
use MageOS\B2BCompanyRolesGraphQl\Model\Resolver\UpdateCompanyRole;
use MageOS\B2BCompanyRolesGraphQl\Model\RoleGraphQlAuthorizer;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;

class UpdateCompanyRoleTest extends TestCase
{
    private RoleGraphQlAuthorizer&Stub $authorizer;
    private CompanyRoleRepositoryInterface&MockObject $roleRepository;
    private UpdateCompanyRole $resolver;

    protected function setUp(): void
    {
        $this->authorizer = $this->createStub(RoleGraphQlAuthorizer::class);
        $this->authorizer->method('requireCustomerId')->willReturn(42);

        $this->roleRepository = $this->createMock(CompanyRoleRepositoryInterface::class);

        $this->resolver = new UpdateCompanyRole(
            $this->authorizer,
            $this->roleRepository,
            new ResourceValidator(new CapabilityRegistry([
                'Purchasing' => ['manage_purchasing' => 'Manage purchasing'],
            ])),
            new CompanyRoleFormatter(),
            new BaseRolePermissions()
        );
    }

    public function testItUpdatesOnlyTheProvidedFields(): void
    {
        $role = $this->createMock(CompanyRoleInterface::class);
        $role->method('getRoleId')->willReturn(5);
        $role->method('getCompanyId')->willReturn(7);
        $role->method('getCode')->willReturn('approver');
        $role->method('getName')->willReturn('Renamed');
        $role->method('getResources')->willReturn([]);
        $role->expects(self::once())->method('setName')->with('Renamed')->willReturnSelf();
        $role->expects(self::never())->method('setCode');

        $this->roleRepository->method('get')->with(5)->willReturn($role);
        $this->roleRepository->expects(self::once())->method('save')->with($role)->willReturn($role);

        $result = $this->resolve(['id' => 5, 'name' => 'Renamed']);

        self::assertSame(
            ['id' => 5, 'code' => 'approver', 'name' => 'Renamed', 'resources' => []],
            $result
        );
    }

    public function testItRefusesTemplateRoles(): void
    {
        $this->roleRepository->method('get')->willReturn(
            $this->roleStub(companyId: null)
        );
        $this->roleRepository->expects(self::never())->method('save');

        $this->expectException(GraphQlAuthorizationException::class);

        $this->resolve(['id' => 5, 'name' => 'Renamed']);
    }

    public function testItRejectsRenamingToACodeTakenByAnotherRole(): void
    {
        $this->roleRepository->method('get')->willReturn(
            $this->roleStub(companyId: 7)
        );

        $other = $this->createStub(CompanyRoleInterface::class);
        $other->method('getRoleId')->willReturn(9);
        $this->roleRepository->method('getByCode')->with(7, 'approver')->willReturn($other);
        $this->roleRepository->expects(self::never())->method('save');

        $this->expectException(GraphQlInputException::class);

        $this->resolve(['id' => 5, 'code' => 'approver']);
    }

    public function testItRejectsRenamingToAReservedBaseCode(): void
    {
        // Renaming a custom role onto a base code would shadow the built-in role.
        $this->roleRepository->method('get')->willReturn(
            $this->roleStub(companyId: 7)
        );
        $this->roleRepository->expects(self::never())->method('getByCode');
        $this->roleRepository->expects(self::never())->method('save');

        $this->expectException(GraphQlInputException::class);

        $this->resolve(['id' => 5, 'code' => 'admin']);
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

    private function roleStub(?int $companyId): CompanyRoleInterface&Stub
    {
        $role = $this->createStub(CompanyRoleInterface::class);
        $role->method('getCompanyId')->willReturn($companyId);

        return $role;
    }
}
