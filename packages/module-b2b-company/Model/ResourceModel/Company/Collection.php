<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Model\ResourceModel\Company;

use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;
use MageOS\B2BCompany\Model\Company as CompanyModel;
use MageOS\B2BCompany\Model\ResourceModel\Company as CompanyResource;

class Collection extends AbstractCollection
{
    protected function _construct(): void
    {
        $this->_init(CompanyModel::class, CompanyResource::class);
    }
}
