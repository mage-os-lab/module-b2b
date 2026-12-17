<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompanyRoles\Model\Role;

use Magento\Ui\DataProvider\AbstractDataProvider;
use MageOS\B2BCompanyRoles\Model\ResourceModel\CompanyRole\CollectionFactory;
use MageOS\B2BCompanyRoles\Model\ResourceModel\RolePermissions;

/**
 * Feeds the role admin form. The granted resources live in a separate table, so
 * they are loaded explicitly per role and exposed as the `resources` array the
 * multiselect binds to (empty on "New").
 */
class DataProvider extends AbstractDataProvider
{
    /**
     * @var array<int, array<string, mixed>>|null
     */
    private ?array $loadedData = null;

    /**
     * @param array<string, mixed> $meta
     * @param array<string, mixed> $data
     */
    public function __construct(
        string $name,
        string $primaryFieldName,
        string $requestFieldName,
        CollectionFactory $collectionFactory,
        private readonly RolePermissions $rolePermissions,
        array $meta = [],
        array $data = []
    ) {
        $this->collection = $collectionFactory->create();

        parent::__construct($name, $primaryFieldName, $requestFieldName, $meta, $data);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getData(): array
    {
        if ($this->loadedData !== null) {
            return $this->loadedData;
        }

        $this->loadedData = [];
        foreach ($this->collection->getItems() as $role) {
            $roleId = (int) $role->getId();
            $roleData = $role->getData();
            $roleData['resources'] = $this->rolePermissions->get($roleId);
            $this->loadedData[$roleId] = $roleData;
        }

        return $this->loadedData;
    }
}
