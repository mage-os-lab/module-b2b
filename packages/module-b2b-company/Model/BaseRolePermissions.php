<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Model;

use MageOS\B2BCompany\Api\Data\CompanyMemberInterface;

/**
 * The fixed permissions of the built-in role codes.
 *
 * `admin` and `buyer` are reserved: their permissions are built in, so neither
 * the fail-closed core default nor a company's custom role configuration can
 * grant or revoke them. `admin` may do everything; `buyer` holds no management
 * capability — buying and viewing one's own orders are not capability-gated, so
 * a plain buyer needs none. Companies extend access with custom role codes, which
 * the roles module resolves; this class governs only the base codes.
 *
 * Shared by the core default resolver and the roles module so both agree on what
 * the base codes mean. See {@see \MageOS\B2BCompany\Api\MemberPermissionResolverInterface}.
 */
class BaseRolePermissions
{
    /**
     * Whether $roleCode is a built-in base code this class governs.
     */
    public function appliesTo(string $roleCode): bool
    {
        return $roleCode === CompanyMemberInterface::ROLE_ADMIN
            || $roleCode === CompanyMemberInterface::ROLE_BUYER;
    }

    /**
     * Whether the built-in base code $roleCode holds any capability. Call only for
     * a code {@see appliesTo()} accepts; `admin` holds all, `buyer` holds none.
     */
    public function isAllowed(string $roleCode): bool
    {
        return $roleCode === CompanyMemberInterface::ROLE_ADMIN;
    }
}
