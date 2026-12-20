<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Api;

use Magento\Framework\Exception\CouldNotSaveException;
use MageOS\B2BCompany\Api\Data\CompanyUnitInterface;

/**
 * Owns the "every company has exactly one default unit" guarantee.
 *
 * @api
 */
interface CompanyUnitManagementInterface
{
    /**
     * The company's default unit, created on first access if it does not yet
     * exist — so companies that predate this module, or were saved without a
     * unit, still resolve to one. Idempotent.
     *
     * @throws CouldNotSaveException
     */
    public function getDefaultUnit(int $companyId): CompanyUnitInterface;
}
