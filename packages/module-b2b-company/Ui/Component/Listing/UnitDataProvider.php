<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Ui\Component\Listing;

use Magento\Framework\View\Element\UiComponent\DataProvider\DataProvider;

/**
 * Data provider for the read-only units grid embedded in the company edit page.
 *
 * The grid is always scoped to the company being edited: the parent form exports
 * its entity_id as the company_id request param (see b2bcompany_company_form.xml),
 * and we filter on it here. With no company_id — a brand-new company that has not
 * been saved, so has no default unit yet — it filters by 0 and returns nothing,
 * so the grid can never list another company's units.
 */
class UnitDataProvider extends DataProvider
{
    public function getSearchResult()
    {
        $result = parent::getSearchResult();
        $result->addFieldToFilter('company_id', (int) $this->request->getParam('company_id'));

        return $result;
    }
}
