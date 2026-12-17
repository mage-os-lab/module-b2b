<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Model;

use MageOS\B2BCompany\Api\MemberPermissionResolverInterface;

/**
 * The fail-closed default: no member holds any capability. A field that requires
 * a permission is therefore inaccessible until an optional roles module installs
 * a real resolver (via a di.xml preference) that can grant capabilities.
 */
class DenyAllMemberPermissions implements MemberPermissionResolverInterface
{
    public function isAllowed(int $customerId, int $companyId, string $permission): bool
    {
        return false;
    }
}
