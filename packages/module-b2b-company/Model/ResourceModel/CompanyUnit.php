<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Model\ResourceModel;

use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

class CompanyUnit extends AbstractDb
{
    protected function _construct(): void
    {
        $this->_init('company_unit', 'unit_id');
    }
}
