<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Model;

use Magento\Framework\Model\AbstractModel;
use MageOS\B2BCompany\Model\ResourceModel\CompanyPaymentMethod as CompanyPaymentMethodResource;

/**
 * A single payment method a company permits at checkout (company_id + method_code).
 * A plain row, not an extensible API entity: the suite only reads it as a set of
 * allowed codes (see CompanyPaymentMethodManagementInterface). A full repository
 * can be added when admin CRUD for the allow-list arrives.
 */
class CompanyPaymentMethod extends AbstractModel
{
    protected function _construct(): void
    {
        $this->_init(CompanyPaymentMethodResource::class);
    }
}
