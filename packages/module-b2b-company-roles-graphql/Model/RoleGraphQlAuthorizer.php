<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompanyRolesGraphQl\Model;

use Magento\Framework\GraphQl\Exception\GraphQlAuthorizationException;
use MageOS\B2BCompany\Api\MemberPermissionResolverInterface;

/**
 * The two gates every role operation shares:
 *   1. an authenticated customer (guests rejected);
 *   2. the manage_roles capability on the target company.
 *
 * The capability check leans on MemberPermissionResolverInterface, which is
 * already fail-closed and only answers true for an *active member* whose role
 * grants the token — so a single call covers both membership and capability,
 * and a non-member is refused with the same message as an under-privileged
 * member (nothing about the company's membership leaks either way).
 */
class RoleGraphQlAuthorizer
{
    public const MANAGE_ROLES = 'manage_roles';

    public function __construct(
        private readonly MemberPermissionResolverInterface $memberPermissions
    ) {
    }

    /**
     * @param mixed $context
     */
    public function requireCustomerId($context): int
    {
        $extension = $context->getExtensionAttributes();
        if ($extension === null || $extension->getIsCustomer() === false) {
            throw new GraphQlAuthorizationException(
                __('The current customer is not authorized to manage company roles.')
            );
        }

        return (int) $context->getUserId();
    }

    public function assertCanManage(int $customerId, int $companyId): void
    {
        if (!$this->memberPermissions->isAllowed($customerId, $companyId, null, self::MANAGE_ROLES)) {
            throw new GraphQlAuthorizationException(
                __('You are not authorized to manage roles for this company.')
            );
        }
    }
}
