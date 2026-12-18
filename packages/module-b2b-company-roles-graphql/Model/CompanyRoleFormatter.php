<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompanyRolesGraphQl\Model;

use MageOS\B2BCompanyRoles\Api\Data\CompanyRoleInterface;

/**
 * Shapes a role into the CompanyRole GraphQL value. One place, so the query and
 * every mutation return the role identically.
 */
class CompanyRoleFormatter
{
    /**
     * @return array{id: int, code: string, name: string, resources: string[]}
     */
    public function format(CompanyRoleInterface $role): array
    {
        return [
            'id' => (int) $role->getRoleId(),
            'code' => $role->getCode(),
            'name' => $role->getName(),
            'resources' => array_values($role->getResources()),
        ];
    }
}
