<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Model\ResourceModel\CompanyMember;

use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;
use MageOS\B2BCompany\Model\CompanyMember as CompanyMemberModel;
use MageOS\B2BCompany\Model\ResourceModel\CompanyMember as CompanyMemberResource;

class Collection extends AbstractCollection
{
    protected function _construct(): void
    {
        $this->_init(CompanyMemberModel::class, CompanyMemberResource::class);
    }
}
