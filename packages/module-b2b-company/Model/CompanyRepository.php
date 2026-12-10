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
use MageOS\B2BCompany\Api\CompanyRepositoryInterface;
use MageOS\B2BCompany\Api\Data\CompanyInterface;
use MageOS\B2BCompany\Model\ResourceModel\Company as CompanyResource;
use MageOS\B2BCompany\Model\ResourceModel\Company\CollectionFactory;

class CompanyRepository implements CompanyRepositoryInterface
{
    public function __construct(
        private readonly CompanyResource $resource,
        private readonly CompanyFactory $companyFactory,
        private readonly CollectionFactory $collectionFactory,
        private readonly SearchResultsInterfaceFactory $searchResultsFactory,
        private readonly CollectionProcessorInterface $collectionProcessor
    ) {
    }

    public function save(CompanyInterface $company): CompanyInterface
    {
        try {
            $this->resource->save($company);
        } catch (\Exception $exception) {
            throw new CouldNotSaveException(__('Could not save the company: %1', $exception->getMessage()), $exception);
        }

        return $company;
    }

    public function get(int $entityId): CompanyInterface
    {
        $company = $this->companyFactory->create();
        $this->resource->load($company, $entityId);
        if (!$company->getEntityId()) {
            throw new NoSuchEntityException(__('No company with id "%1" exists.', $entityId));
        }

        return $company;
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

    public function delete(CompanyInterface $company): bool
    {
        try {
            $this->resource->delete($company);
        } catch (\Exception $exception) {
            throw new CouldNotDeleteException(__('Could not delete the company: %1', $exception->getMessage()), $exception);
        }

        return true;
    }

    public function deleteById(int $entityId): bool
    {
        return $this->delete($this->get($entityId));
    }
}
