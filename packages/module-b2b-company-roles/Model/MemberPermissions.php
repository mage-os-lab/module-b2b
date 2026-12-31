<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompanyRoles\Model;

use MageOS\B2BCompany\Api\MemberPermissionResolverInterface;
use MageOS\B2BCompany\Model\ActiveMemberRole;
use MageOS\B2BCompany\Model\BaseRolePermissions;
use MageOS\B2BCompanyRoles\Api\CompanyRoleRepositoryInterface;

/**
 * Resolves a member's capabilities by following the membership to its role:
 *   active member of (customer, company) -> role_code -> role -> resources.
 *
 * The built-in base codes keep their fixed permissions ({@see BaseRolePermissions}
 * — `admin` all, `buyer` none): a company cannot weaken or widen them with a role
 * row, so they are answered before any lookup. Only custom codes are resolved
 * through the company's own roles. Fail-closed at every step: a customer who is
 * not an active member, a custom code with no role defined, or a role that does
 * not grant the token all resolve to false. This replaces Company core's base-role
 * default once the roles module is installed.
 */
class MemberPermissions implements MemberPermissionResolverInterface
{
    public function __construct(
        private readonly ActiveMemberRole $activeMemberRole,
        private readonly BaseRolePermissions $baseRolePermissions,
        private readonly CompanyRoleRepositoryInterface $roleRepository
    ) {
    }

    public function isAllowed(int $customerId, int $companyId, ?int $unitId, string $permission): bool
    {
        $roleCode = $this->activeMemberRole->forCustomer($customerId, $companyId, $unitId);
        if ($roleCode === null) {
            return false;
        }

        if ($this->baseRolePermissions->appliesTo($roleCode)) {
            return $this->baseRolePermissions->isAllowed($roleCode);
        }

        $role = $this->roleRepository->getByCode($companyId, $roleCode);
        if ($role === null) {
            return false;
        }

        return in_array($permission, $role->getResources(), true);
    }
}
