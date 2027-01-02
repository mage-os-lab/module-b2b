<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompanyRoles\Setup\Patch\Data;

use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;
use MageOS\B2BCompany\Api\Data\CompanyMemberInterface;
use MageOS\B2BCompany\Model\BaseRolePermissions;

/**
 * The base codes (admin, buyer) carry fixed, built-in permissions resolved by
 * Company core, never by a company_role row. Earlier builds let a custom role be
 * created with one of those codes; such a row is silently ignored by the resolver
 * yet still appears granted in the Admin and the API. Reserving the codes stops
 * new ones, and this patch clears any that already exist so the UI and the API
 * stop advertising a grant that never took effect.
 *
 * Case matters and must match the reservation exactly. `company_role.code` is a
 * case-insensitive column (utf8mb4_general_ci), but {@see BaseRolePermissions}
 * reserves the codes case-sensitively, so only literal `admin`/`buyer` are base
 * codes — `Buyer`, `ADMIN`, … remain legitimate custom roles. A plain
 * `code IN ('admin','buyer')` would match those case-insensitively and wrongly
 * delete them, stranding their members. So we read the case-insensitive
 * candidates and delete only the ones BaseRolePermissions actually reserves,
 * keeping the patch and the resolver on one definition.
 *
 * Removing a genuinely base-coded row is safe: a member resolves a base code
 * through the built-in path keyed by role_code, not through this table, so no
 * member loses access. The company_role_permission rows follow via the foreign
 * key's ON DELETE CASCADE. (A member who had been pointed at a *custom* lowercase
 * `admin`/`buyer` role does change behaviour — see the roles module README
 * upgrade notes for how to migrate those assignments.)
 */
class RemoveReservedRoleCodes implements DataPatchInterface
{
    public function __construct(
        private readonly ModuleDataSetupInterface $moduleDataSetup,
        private readonly BaseRolePermissions $baseRolePermissions
    ) {
    }

    public function apply(): self
    {
        $connection = $this->moduleDataSetup->getConnection();
        $table = $this->moduleDataSetup->getTable('company_role');

        // Case-insensitive prefilter narrows the read; the exact, case-sensitive
        // decision is BaseRolePermissions' — the same one the resolver uses.
        $select = $connection->select()
            ->from($table, ['role_id', 'code'])
            ->where('code IN (?)', [CompanyMemberInterface::ROLE_ADMIN, CompanyMemberInterface::ROLE_BUYER]);

        $reservedIds = [];
        foreach ($connection->fetchPairs($select) as $roleId => $code) {
            if ($this->baseRolePermissions->appliesTo((string) $code)) {
                $reservedIds[] = (int) $roleId;
            }
        }

        if ($reservedIds !== []) {
            $connection->delete($table, ['role_id IN (?)' => $reservedIds]);
        }

        return $this;
    }

    /**
     * @return array<int, class-string>
     */
    public static function getDependencies(): array
    {
        return [];
    }

    /**
     * @return array<int, string>
     */
    public function getAliases(): array
    {
        return [];
    }
}
