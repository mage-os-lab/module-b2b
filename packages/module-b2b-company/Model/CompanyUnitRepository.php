<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Model;

use Magento\Framework\Api\SearchCriteria\CollectionProcessorInterface;
use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Api\SearchResultsInterface;
use Magento\Framework\Api\SearchResultsInterfaceFactory;
use Magento\Framework\Exception\CouldNotDeleteException;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\NoSuchEntityException;
use MageOS\B2BCompany\Api\CompanyUnitRepositoryInterface;
use MageOS\B2BCompany\Api\Data\CompanyUnitInterface;
use MageOS\B2BCompany\Model\ResourceModel\CompanyUnit as CompanyUnitResource;
use MageOS\B2BCompany\Model\ResourceModel\CompanyUnit\CollectionFactory;

class CompanyUnitRepository implements CompanyUnitRepositoryInterface
{
    public function __construct(
        private readonly CompanyUnitResource $resource,
        private readonly CompanyUnitFactory $unitFactory,
        private readonly CollectionFactory $collectionFactory,
        private readonly SearchResultsInterfaceFactory $searchResultsFactory,
        private readonly CollectionProcessorInterface $collectionProcessor
    ) {
    }

    public function save(CompanyUnitInterface $unit): CompanyUnitInterface
    {
        try {
            $this->resource->save($unit);
        } catch (\Exception $exception) {
            throw new CouldNotSaveException(__('Could not save the unit: %1', $exception->getMessage()), $exception);
        }

        return $unit;
    }

    public function get(int $unitId): CompanyUnitInterface
    {
        $unit = $this->unitFactory->create();
        $this->resource->load($unit, $unitId);
        if (!$unit->getUnitId()) {
            throw new NoSuchEntityException(__('No company unit with id "%1" exists.', $unitId));
        }

        return $unit;
    }

    public function getList(SearchCriteriaInterface $searchCriteria): SearchResultsInterface
    {
        $collection = $this->collectionFactory->create();
        $this->collectionProcessor->process($searchCriteria, $collection);

        /** @var SearchResultsInterface $searchResults */
        $searchResults = $this->searchResultsFactory->create();
        $searchResults->setSearchCriteria($searchCriteria);
        $searchResults->setItems($collection->getItems());
        $searchResults->setTotalCount($collection->getSize());

        return $searchResults;
    }

    public function delete(CompanyUnitInterface $unit): bool
    {
        // The default unit is the fallback owner of everything a company does
        // not assign to a more specific unit, so it must always exist.
        if ($unit->isDefault()) {
            throw new CouldNotDeleteException(__('The default unit cannot be deleted.'));
        }

        try {
            $this->resource->delete($unit);
        } catch (\Exception $exception) {
            throw new CouldNotDeleteException(__('Could not delete the unit: %1', $exception->getMessage()), $exception);
        }

        return true;
    }

    public function deleteById(int $unitId): bool
    {
        return $this->delete($this->get($unitId));
    }

    public function deactivate(CompanyUnitInterface $unit): CompanyUnitInterface
    {
        // The default unit is a company's guaranteed fallback owner, so it stays
        // active for as long as the company exists; anything else can be retired.
        if ($unit->isDefault()) {
            throw new CouldNotDeleteException(__('The default unit cannot be deactivated.'));
        }

        $unit->setIsActive(false);

        return $this->save($unit);
    }
}
