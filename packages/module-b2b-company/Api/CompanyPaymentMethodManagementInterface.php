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
     * The payment method codes a company restricts checkout to.
     *
     * An empty array means the company has configured no restriction, so every
     * method stays available — never "no methods allowed". Callers treat empty
     * as "do not restrict".
     *
     * @return string[]
     */
    public function getAllowedMethodCodes(int $companyId): array;
}
