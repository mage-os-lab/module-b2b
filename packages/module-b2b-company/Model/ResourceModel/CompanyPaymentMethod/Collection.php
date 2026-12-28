<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Model\ResourceModel\CompanyPaymentMethod;

use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;
use MageOS\B2BCompany\Model\CompanyPaymentMethod as CompanyPaymentMethodModel;
use MageOS\B2BCompany\Model\ResourceModel\CompanyPaymentMethod as CompanyPaymentMethodResource;

class Collection extends AbstractCollection
{
    protected function _construct(): void
    {
        $this->_init(CompanyPaymentMethodModel::class, CompanyPaymentMethodResource::class);
    }
}
