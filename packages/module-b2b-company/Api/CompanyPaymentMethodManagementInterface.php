<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Api;

/**
 * Reads a company's payment-method allow-list.
 *
 * @api
 */
interface CompanyPaymentMethodManagementInterface
{
    /**
     * The payment method codes checkout is restricted to for a company, or for one
     * of its units.
     *
     * Most-specific-wins: when a unit is given and it has its own allow-list, that
     * list is used; otherwise the company-wide list (entries with no unit) applies.
     * An empty array means no restriction was configured, so every method stays
     * available — never "no methods allowed". Callers treat empty as "do not
     * restrict".
     *
     * @return string[]
     */
    public function getAllowedMethodCodes(int $companyId, ?int $unitId = null): array;
}
