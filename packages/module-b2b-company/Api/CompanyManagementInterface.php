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
     * Close a company instead of deleting it: mark it {@see CompanyStatus::CLOSED},
     * disable its members and deactivate its non-default units, so the company and
     * every order placed for it stay on record. Idempotent — closing an already
     * closed company is a no-op that still returns it.
     *
     * @throws NoSuchEntityException if no company with that id exists.
     */
    public function close(int $companyId): CompanyInterface;
}
