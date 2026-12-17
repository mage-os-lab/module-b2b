<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompanyGraphQl\Plugin;

use Magento\Framework\Api\SearchResultsInterface;
use MageOS\B2BCompany\Api\CompanyRepositoryInterface;
use MageOS\B2BCompany\Api\Data\CompanyInterface;

/**
 * Supplies sample values for the two demo extension attributes so field-visibility
 * enforcement can be exercised against real extension attributes. These values are
 * synthetic (no persistence yet) — real storage for custom fields is a separate
 * concern; this only needs the attributes to carry a value so the adapter has
 * something to filter.
 */
class SampleCompanyAttributes
{
    public function afterGet(
        CompanyRepositoryInterface $subject,
        CompanyInterface $result
    ): CompanyInterface {
        return $this->populate($result);
    }

    public function afterGetList(
        CompanyRepositoryInterface $subject,
        SearchResultsInterface $result
    ): SearchResultsInterface {
        foreach ($result->getItems() as $company) {
            $this->populate($company);
        }

        return $result;
    }

    private function populate(CompanyInterface $company): CompanyInterface
    {
        $extension = $company->getExtensionAttributes();
        $extension->setPoReference('PO-' . (int) $company->getEntityId()); // customer-facing
        $extension->setInternalRating('A');                                // admin-only
        $company->setExtensionAttributes($extension);

        return $company;
    }
}
