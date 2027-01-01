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

/**
 * The base codes (admin, buyer) carry fixed, built-in permissions resolved by
 * Company core, never by a company_role row. Earlier builds let a custom role be
 * created with one of those codes; such a row is silently ignored by the resolver
 * yet still appears granted in the Admin and the API. Reserving the codes stops
 * new ones, and this patch clears any that already exist so the UI and the API
 * stop advertising a grant that never took effect.
 *
 * Removing the row is safe: a member resolves a base code through the built-in
 * path keyed by role_code, not through this table, so no member loses access.
 * The company_role_permission rows are removed by the foreign key's ON DELETE
 * CASCADE.
 */
class RemoveReservedRoleCodes implements DataPatchInterface
{
    public function __construct(
        private readonly ModuleDataSetupInterface $moduleDataSetup
    ) {
    }

    public function apply(): self
    {
        $connection = $this->moduleDataSetup->getConnection();
        $connection->delete(
            $this->moduleDataSetup->getTable('company_role'),
            [
                'code IN (?)' => [
                    CompanyMemberInterface::ROLE_ADMIN,
                    CompanyMemberInterface::ROLE_BUYER,
                ],
            ]
        );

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
