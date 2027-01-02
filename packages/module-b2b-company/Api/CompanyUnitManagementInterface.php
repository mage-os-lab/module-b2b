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

    /**
     * The company's active units, the default first and the rest by name — the
     * set an admin edits per-unit settings for. Retired (is_active = 0) units are
     * omitted; an empty array means the company has not been saved yet (its
     * default is created on save).
     *
     * @return CompanyUnitInterface[]
     */
    public function getUnits(int $companyId): array;
}
