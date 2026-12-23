<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Model\ResourceModel\CompanyUnit;

use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;
use MageOS\B2BCompany\Model\CompanyUnit as CompanyUnitModel;
use MageOS\B2BCompany\Model\ResourceModel\CompanyUnit as CompanyUnitResource;

class Collection extends AbstractCollection
{
    protected function _construct(): void
    {
        $this->_init(CompanyUnitModel::class, CompanyUnitResource::class);
    }
}
