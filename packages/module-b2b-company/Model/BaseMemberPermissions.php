<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Model;

use MageOS\B2BCompany\Api\MemberPermissionResolverInterface;

/**
 * The core default: the built-in base roles work, everything else is denied.
 *
 * An active member whose role is a base code gets its fixed permissions ({@see
 * BaseRolePermissions} — `admin` all, `buyer` none); a non-member or a custom
 * role code resolves to false, so a field that requires a custom capability stays
 * locked until the optional roles module installs a resolver that gives custom
 * codes meaning. Fail-closed for custom capabilities, while the base roles always
 * work without the roles module.
 */
class BaseMemberPermissions implements MemberPermissionResolverInterface
{
    public function __construct(
        private readonly ActiveMemberRole $activeMemberRole,
        private readonly BaseRolePermissions $baseRolePermissions
    ) {
    }

    public function isAllowed(int $customerId, int $companyId, ?int $unitId, string $permission): bool
    {
        $roleCode = $this->activeMemberRole->forCustomer($customerId, $companyId, $unitId);
        if ($roleCode === null || !$this->baseRolePermissions->appliesTo($roleCode)) {
            return false;
        }

        return $this->baseRolePermissions->isAllowed($roleCode);
    }
}
