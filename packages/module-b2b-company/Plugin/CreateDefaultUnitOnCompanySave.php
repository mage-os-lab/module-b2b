<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Plugin;

use MageOS\B2BCompany\Api\CompanyRepositoryInterface;
use MageOS\B2BCompany\Api\CompanyUnitManagementInterface;
use MageOS\B2BCompany\Api\Data\CompanyInterface;

/**
 * Give every company its default unit the moment it is first saved, so the unit
 * is there for anything that attaches to it. getDefaultUnit is idempotent, so a
 * later update of the same company is a no-op beyond one lookup.
 */
class CreateDefaultUnitOnCompanySave
{
    public function __construct(
        private readonly CompanyUnitManagementInterface $unitManagement
    ) {
    }

    public function afterSave(
        CompanyRepositoryInterface $subject,
        CompanyInterface $result
    ): CompanyInterface {
        $companyId = (int) $result->getEntityId();
        if ($companyId !== 0) {
            $this->unitManagement->getDefaultUnit($companyId);
        }

        return $result;
    }
}
