<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Model\ResourceModel\CompanyAddress;

use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;
use MageOS\B2BCompany\Model\CompanyAddress as CompanyAddressModel;
use MageOS\B2BCompany\Model\ResourceModel\CompanyAddress as CompanyAddressResource;

class Collection extends AbstractCollection
{
    protected function _construct(): void
    {
        $this->_init(CompanyAddressModel::class, CompanyAddressResource::class);
    }
}
