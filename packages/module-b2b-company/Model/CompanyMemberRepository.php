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
use MageOS\B2BCompany\Api\CompanyMemberRepositoryInterface;
use MageOS\B2BCompany\Api\Data\CompanyMemberInterface;
use MageOS\B2BCompany\Model\ResourceModel\CompanyMember as CompanyMemberResource;
use MageOS\B2BCompany\Model\ResourceModel\CompanyMember\CollectionFactory;

class CompanyMemberRepository implements CompanyMemberRepositoryInterface
{
    public function __construct(
        private readonly CompanyMemberResource $resource,
        private readonly CompanyMemberFactory $memberFactory,
        private readonly CollectionFactory $collectionFactory,
        private readonly SearchResultsInterfaceFactory $searchResultsFactory,
        private readonly CollectionProcessorInterface $collectionProcessor
    ) {
    }

    public function save(CompanyMemberInterface $member): CompanyMemberInterface
    {
        try {
            $this->resource->save($member);
        } catch (\Exception $exception) {
            throw new CouldNotSaveException(__('Could not save the member: %1', $exception->getMessage()), $exception);
        }

        return $member;
    }

    public function get(int $memberId): CompanyMemberInterface
    {
        $member = $this->memberFactory->create();
        $this->resource->load($member, $memberId);
        if (!$member->getMemberId()) {
            throw new NoSuchEntityException(__('No company member with id "%1" exists.', $memberId));
        }

        return $member;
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

    public function delete(CompanyMemberInterface $member): bool
    {
        try {
            $this->resource->delete($member);
        } catch (\Exception $exception) {
            throw new CouldNotDeleteException(__('Could not delete the member: %1', $exception->getMessage()), $exception);
        }

        return true;
    }

    public function deleteById(int $memberId): bool
    {
        return $this->delete($this->get($memberId));
    }
}
