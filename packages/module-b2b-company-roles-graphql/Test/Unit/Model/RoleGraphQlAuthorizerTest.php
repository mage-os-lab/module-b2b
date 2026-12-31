<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompanyRolesGraphQl\Test\Unit\Model;

use Magento\Framework\GraphQl\Exception\GraphQlAuthorizationException;
use Magento\GraphQl\Model\Query\ContextExtensionInterface;
use Magento\GraphQl\Model\Query\ContextInterface;
use MageOS\B2BCompany\Api\MemberPermissionResolverInterface;
use MageOS\B2BCompanyRolesGraphQl\Model\RoleGraphQlAuthorizer;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;

class RoleGraphQlAuthorizerTest extends TestCase
{
    public function testItRejectsGuests(): void
    {
        $authorizer = new RoleGraphQlAuthorizer($this->createStub(MemberPermissionResolverInterface::class));

        $this->expectException(GraphQlAuthorizationException::class);

        $authorizer->requireCustomerId($this->context(isCustomer: false, userId: 0));
    }

    public function testItReturnsTheAuthenticatedCustomerId(): void
    {
        $authorizer = new RoleGraphQlAuthorizer($this->createStub(MemberPermissionResolverInterface::class));

        self::assertSame(42, $authorizer->requireCustomerId($this->context(isCustomer: true, userId: 42)));
    }

    public function testItPassesWhenTheMemberHasManageRoles(): void
    {
        /** @var MemberPermissionResolverInterface&MockObject $permissions */
        $permissions = $this->createMock(MemberPermissionResolverInterface::class);
        $permissions->expects(self::once())
            ->method('isAllowed')
            ->with(42, 7, null, 'manage_roles')
            ->willReturn(true);

        (new RoleGraphQlAuthorizer($permissions))->assertCanManage(42, 7);
    }

    public function testItRejectsWhenTheMemberLacksManageRoles(): void
    {
        $permissions = $this->createStub(MemberPermissionResolverInterface::class);
        $permissions->method('isAllowed')->willReturn(false);

        $this->expectException(GraphQlAuthorizationException::class);

        (new RoleGraphQlAuthorizer($permissions))->assertCanManage(42, 7);
    }

    private function context(bool $isCustomer, int $userId): ContextInterface&Stub
    {
        $extension = $this->createStub(ContextExtensionInterface::class);
        $extension->method('getIsCustomer')->willReturn($isCustomer);

        $context = $this->createStub(ContextInterface::class);
        $context->method('getExtensionAttributes')->willReturn($extension);
        $context->method('getUserId')->willReturn($userId);

        return $context;
    }
}
