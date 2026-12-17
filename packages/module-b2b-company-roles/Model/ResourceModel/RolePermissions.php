<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompanyRoles\Model\ResourceModel;

use Magento\Framework\App\ResourceConnection;

/**
 * Reads and writes the capability tokens (resources) of a role in
 * company_role_permission. Kept separate from the role's AbstractDb resource so
 * the repository can load and persist the set explicitly, without relying on
 * load/save hooks.
 */
class RolePermissions
{
    private const TABLE = 'company_role_permission';

    public function __construct(
        private readonly ResourceConnection $resourceConnection
    ) {
    }

    /**
     * @return string[]
     */
    public function get(int $roleId): array
    {
        $connection = $this->resourceConnection->getConnection();
        $select = $connection->select()
            ->from($this->resourceConnection->getTableName(self::TABLE), 'resource')
            ->where('role_id = ?', $roleId);

        return array_map('strval', $connection->fetchCol($select));
    }

    /**
     * Replace the role's resource set with exactly the given tokens.
     *
     * @param string[] $resources
     */
    public function save(int $roleId, array $resources): void
    {
        $connection = $this->resourceConnection->getConnection();
        $table = $this->resourceConnection->getTableName(self::TABLE);

        $connection->delete($table, ['role_id = ?' => $roleId]);

        $rows = [];
        foreach (array_unique($resources) as $resource) {
            $rows[] = ['role_id' => $roleId, 'resource' => (string) $resource];
        }
        if ($rows !== []) {
            $connection->insertMultiple($table, $rows);
        }
    }
}
