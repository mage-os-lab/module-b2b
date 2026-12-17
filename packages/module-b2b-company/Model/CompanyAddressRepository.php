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
use MageOS\B2BCompany\Api\CompanyAddressRepositoryInterface;
use MageOS\B2BCompany\Api\Data\CompanyAddressInterface;
use MageOS\B2BCompany\Model\ResourceModel\CompanyAddress as CompanyAddressResource;
use MageOS\B2BCompany\Model\ResourceModel\CompanyAddress\CollectionFactory;

class CompanyAddressRepository implements CompanyAddressRepositoryInterface
{
    public function __construct(
        private readonly CompanyAddressResource $resource,
        private readonly CompanyAddressFactory $addressFactory,
        private readonly CollectionFactory $collectionFactory,
        private readonly SearchResultsInterfaceFactory $searchResultsFactory,
        private readonly CollectionProcessorInterface $collectionProcessor
    ) {
    }

    public function save(CompanyAddressInterface $address): CompanyAddressInterface
    {
        try {
            $this->resource->save($address);
        } catch (\Exception $exception) {
            throw new CouldNotSaveException(__('Could not save the address: %1', $exception->getMessage()), $exception);
        }

        return $address;
    }

    public function get(int $addressId): CompanyAddressInterface
    {
        $address = $this->addressFactory->create();
        $this->resource->load($address, $addressId);
        if (!$address->getAddressId()) {
            throw new NoSuchEntityException(__('No company address with id "%1" exists.', $addressId));
        }

        return $address;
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

    public function delete(CompanyAddressInterface $address): bool
    {
        try {
            $this->resource->delete($address);
        } catch (\Exception $exception) {
            throw new CouldNotDeleteException(__('Could not delete the address: %1', $exception->getMessage()), $exception);
        }

        return true;
    }

    public function deleteById(int $addressId): bool
    {
        return $this->delete($this->get($addressId));
    }
}
