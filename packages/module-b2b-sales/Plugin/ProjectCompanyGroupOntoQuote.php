<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BSales\Plugin;

use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Quote\Model\Quote;
use MageOS\B2BCompany\Api\CompanyRepositoryInterface;

/**
 * Keeps a company cart's price group correct across customer re-loads.
 *
 * Quote::setCustomer() runs the customer_account->to_quote fieldset copy, which
 * overwrites customer_group_id with the customer's personal group. Checkout
 * re-sets the customer on the quote on every logged-in load, so on a company
 * cart that copy would silently undo the buying context's price group. We
 * therefore treat the quote's group as a projection of its stored company
 * context: after setCustomer, when the cart carries a company_id, re-force the
 * group to that company's price group. It runs after core's copy, so it wins;
 * it is idempotent; and it needs no cart-resolution override.
 */
class ProjectCompanyGroupOntoQuote
{
    public function __construct(
        private readonly CompanyRepositoryInterface $companyRepository
    ) {
    }

    public function afterSetCustomer(Quote $subject, Quote $result): Quote
    {
        $companyId = $subject->getData('company_id');
        if (empty($companyId)) {
            // A personal (B2C) cart keeps the group core assigned.
            return $result;
        }

        try {
            $groupId = $this->companyRepository->get((int) $companyId)->getCustomerGroupId();
        } catch (NoSuchEntityException) {
            // The cart points at a company that no longer exists; leave the
            // group as core set it rather than fail a customer load.
            return $result;
        }

        if ($groupId !== null) {
            $subject->setData('customer_group_id', (int) $groupId);
        }

        return $result;
    }
}
