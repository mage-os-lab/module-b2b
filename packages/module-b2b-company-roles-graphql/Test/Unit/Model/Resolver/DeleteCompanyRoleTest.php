<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompanyRolesGraphQl\Test\Unit\Model\Resolver;

use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlAuthorizationException;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Magento\GraphQl\Model\Query\ContextInterface;
use MageOS\B2BCompanyRoles\Api\CompanyRoleRepositoryInterface;
use MageOS\B2BCompanyRoles\Api\Data\CompanyRoleInterface;
use MageOS\B2BCompanyRolesGraphQl\Model\Resolver\DeleteCompanyRole;
use MageOS\B2BCompanyRolesGraphQl\Model\RoleGraphQlAuthorizer;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;

class DeleteCompanyRoleTest extends TestCase
{
    private RoleGraphQlAuthorizer&Stub $authorizer;
    private CompanyRoleRepositoryInterface&MockObject $roleRepository;
    private DeleteCompanyRole $resolver;

    protected function setUp(): void
    {
        $this->authorizer = $this->createStub(RoleGraphQlAuthorizer::class);
        $this->authorizer->method('requireCustomerId')->willReturn(42);

        $this->roleRepository = $this->createMock(CompanyRoleRepositoryInterface::class);
        $this->resolver = new DeleteCompanyRole($this->authorizer, $this->roleRepository);
    }

    public function testItDeletesACompanyScopedRole(): void
    {
        $role = $this->role(companyId: 7);
        $this->roleRepository->method('get')->with(5)->willReturn($role);
        $this->roleRepository->expects(self::once())->method('delete')->with($role)->willReturn(true);

        self::assertSame(['success' => true], $this->resolve(5));
    }

    public function testItRefusesTemplateRoles(): void
    {
        $this->roleRepository->method('get')->willReturn($this->role(companyId: null));
        $this->roleRepository->expects(self::never())->method('delete');

        $this->expectException(GraphQlAuthorizationException::class);

        $this->resolve(5);
    }

    /**
     * @return array<string, mixed>
     */
    private function resolve(int $roleId): array
    {
        return $this->resolver->resolve(
            $this->createStub(Field::class),
            $this->createStub(ContextInterface::class),
            $this->createStub(ResolveInfo::class),
            null,
            ['input' => ['id' => $roleId]]
        );
    }

    private function role(?int $companyId): CompanyRoleInterface&Stub
    {
        $role = $this->createStub(CompanyRoleInterface::class);
        $role->method('getCompanyId')->willReturn($companyId);

        return $role;
    }
}
