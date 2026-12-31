<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Api;

/**
 * Reads and writes a company's payment-method allow-list.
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

    /**
     * The method codes stored at exactly one scope, with NO inheritance.
     *
     * The scope is the company itself (unit null) or one of its units. Unlike
     * {@see getAllowedMethodCodes()}, a unit with no list of its own returns []
     * here — never the company-wide list. This is the raw list an admin edits for
     * that scope, so it pairs with {@see setAllowedMethodCodes()}; the checkout
     * read is getAllowedMethodCodes(), which applies most-specific-wins.
     *
     * @return string[]
     */
    public function getConfiguredMethodCodes(int $companyId, ?int $unitId = null): array;

    /**
     * Replace the allow-list at one scope with $methodCodes.
     *
     * The scope is the company itself (unit null) or one of its units. Only that
     * scope's entries are touched — setting the company-wide list leaves every
     * unit's own list intact, and vice versa. An empty $methodCodes clears the
     * scope, which (per getAllowedMethodCodes) restores "do not restrict" there.
     *
     * @param string[] $methodCodes
     */
    public function setAllowedMethodCodes(int $companyId, array $methodCodes, ?int $unitId = null): void;
}
