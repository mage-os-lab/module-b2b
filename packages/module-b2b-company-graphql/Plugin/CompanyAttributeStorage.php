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
 * Round-trips the two sample custom fields between their storage columns
 * (see db_schema.xml) and the entity's extension attributes: loads them after a
 * read so the adapter can expose them, and persists them before a save. The
 * columns live on the company table; the API surface is the extension attributes.
 */
class CompanyAttributeStorage
{
    public function afterGet(
        CompanyRepositoryInterface $subject,
        CompanyInterface $result
    ): CompanyInterface {
        return $this->load($result);
    }

    public function afterGetList(
        CompanyRepositoryInterface $subject,
        SearchResultsInterface $result
    ): SearchResultsInterface {
        foreach ($result->getItems() as $company) {
            $this->load($company);
        }

        return $result;
    }

    /**
     * Persist extension-attribute values back to their columns before save.
     *
     * @return array{0: CompanyInterface}
     */
    public function beforeSave(
        CompanyRepositoryInterface $subject,
        CompanyInterface $company
    ): array {
        $extension = $company->getExtensionAttributes();
        if ($extension !== null) {
            if ($extension->getPoReference() !== null) {
                $company->setData('po_reference', $extension->getPoReference());
            }
            if ($extension->getInternalRating() !== null) {
                $company->setData('internal_rating', $extension->getInternalRating());
            }
        }

        return [$company];
    }

    private function load(CompanyInterface $company): CompanyInterface
    {
        $extension = $company->getExtensionAttributes();

        $poReference = $company->getData('po_reference');
        if ($poReference !== null) {
            $extension->setPoReference((string) $poReference);
        }

        $internalRating = $company->getData('internal_rating');
        if ($internalRating !== null) {
            $extension->setInternalRating((string) $internalRating);
        }

        $company->setExtensionAttributes($extension);

        return $company;
    }
}
