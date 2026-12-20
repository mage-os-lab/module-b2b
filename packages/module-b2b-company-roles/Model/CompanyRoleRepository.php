<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompanyRoles\Model;

use Magento\Framework\Api\SearchCriteria\CollectionProcessorInterface;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Api\SearchResultsInterface;
use Magento\Framework\Api\SearchResultsInterfaceFactory;
use Magento\Framework\Exception\CouldNotDeleteException;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\NoSuchEntityException;
use MageOS\B2BCompanyRoles\Api\CompanyRoleRepositoryInterface;
use MageOS\B2BCompanyRoles\Api\Data\CompanyRoleInterface;
use MageOS\B2BCompanyRoles\Model\ResourceModel\CompanyRole as CompanyRoleResource;
use MageOS\B2BCompanyRoles\Model\ResourceModel\CompanyRole\CollectionFactory;
use MageOS\B2BCompanyRoles\Model\ResourceModel\RolePermissions;

class CompanyRoleRepository implements CompanyRoleRepositoryInterface
{
    public function __construct(
        private readonly CompanyRoleResource $resource,
        private readonly CompanyRoleFactory $roleFactory,
        private readonly CollectionFactory $collectionFactory,
        private readonly SearchResultsInterfaceFactory $searchResultsFactory,
        private readonly CollectionProcessorInterface $collectionProcessor,
        private readonly SearchCriteriaBuilder $searchCriteriaBuilder,
        private readonly RolePermissions $rolePermissions
    ) {
    }

    public function save(CompanyRoleInterface $role): CompanyRoleInterface
    {
        // The role row and its capability rows (a delete-then-insert in
        // RolePermissions) must land together. Without one transaction, a
        // failure between them can leave a saved role whose capabilities were
        // just cleared. They share the 'default' connection, so a single outer
        // transaction spans both and rolls the whole save back on any error.
        $connection = $this->resource->getConnection();
        $connection->beginTransaction();
        try {
            $this->resource->save($role);
            $this->rolePermissions->save((int) $role->getRoleId(), $role->getResources());
            $connection->commit();
        } catch (\Exception $exception) {
            $connection->rollBack();
            throw new CouldNotSaveException(__('Could not save the role: %1', $exception->getMessage()), $exception);
        }

        return $role;
    }

    public function get(int $roleId): CompanyRoleInterface
    {
        $role = $this->roleFactory->create();
        $this->resource->load($role, $roleId);
        if (!$role->getRoleId()) {
            throw new NoSuchEntityException(__('No company role with id "%1" exists.', $roleId));
        }
        $role->setResources($this->rolePermissions->get((int) $role->getRoleId()));

        return $role;
    }

    public function getByCode(int $companyId, string $roleCode): ?CompanyRoleInterface
    {
        $criteria = $this->searchCriteriaBuilder
            ->addFilter(CompanyRoleInterface::COMPANY_ID, $companyId)
            ->addFilter(CompanyRoleInterface::CODE, $roleCode)
            ->create();

        foreach ($this->getList($criteria)->getItems() as $role) {
            return $role;
        }

        return null;
    }

    public function getList(SearchCriteriaInterface $searchCriteria): SearchResultsInterface
    {
        $collection = $this->collectionFactory->create();
        $this->collectionProcessor->process($searchCriteria, $collection);

        $items = [];
        foreach ($collection->getItems() as $role) {
            /** @var CompanyRoleInterface $role */
            $role->setResources($this->rolePermissions->get((int) $role->getRoleId()));
            $items[] = $role;
        }

        /** @var SearchResultsInterface $searchResults */
        $searchResults = $this->searchResultsFactory->create();
        $searchResults->setSearchCriteria($searchCriteria);
        $searchResults->setItems($items);
        $searchResults->setTotalCount($collection->getSize());

        return $searchResults;
    }

    public function delete(CompanyRoleInterface $role): bool
    {
        try {
            // company_role_permission rows cascade on the FK when the role is removed.
            $this->resource->delete($role);
        } catch (\Exception $exception) {
            throw new CouldNotDeleteException(__('Could not delete the role: %1', $exception->getMessage()), $exception);
        }

        return true;
    }

    public function deleteById(int $roleId): bool
    {
        return $this->delete($this->get($roleId));
    }
}
