<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Api;

use Magento\Framework\Exception\NoSuchEntityException;
use MageOS\B2BCompany\Api\Data\CompanyInterface;

/**
 * Company lifecycle operations that span more than one entity.
 *
 * @api
 */
interface CompanyManagementInterface
{
    /**
     * Close a company instead of deleting it: mark it {@see CompanyStatus::CLOSED}
     * so it can no longer transact and drops out of the buyer-facing selectors,
     * while the company and every order placed for it stay on record. Members and
     * units are left untouched — closing those is a separate, deliberate action —
     * so approving the company again restores it exactly as it was. Idempotent:
     * closing an already closed company is a no-op that still returns it.
     *
     * @throws NoSuchEntityException if no company with that id exists.
     */
    public function close(int $companyId): CompanyInterface;
}
