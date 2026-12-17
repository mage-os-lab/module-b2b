<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompanyRoles\Model\ResourceModel\CompanyRole;

use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;
use MageOS\B2BCompanyRoles\Model\CompanyRole as CompanyRoleModel;
use MageOS\B2BCompanyRoles\Model\ResourceModel\CompanyRole as CompanyRoleResource;

class Collection extends AbstractCollection
{
    protected function _construct(): void
    {
        $this->_init(CompanyRoleModel::class, CompanyRoleResource::class);
    }
}
