<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BSales\Api;

use Magento\Quote\Api\Data\CartInterface;
use MageOS\B2BSales\Api\Data\BuyingContextInterface;

/**
 * Sets and reads the buying context of a cart.
 *
 * The cart's company / unit / member columns ARE the context — there is no
 * separate pointer. Switching repoints the one active cart: it validates that
 * the customer may buy as the company, derives the membership, defaults the
 * unit, and switches the cart to the company's price group. A personal context
 * (null company) clears all of that back to a B2C cart. Either way the cart is
 * repriced.
 */
interface BuyingContextManagementInterface
{
    /**
     * Apply a buying context to the cart and return what was applied.
     *
     * @param CartInterface $cart The cart to repoint.
     * @param int|null $companyId Company to buy as, or null for a personal cart.
     * @param int|null $companyUnitId Unit within the company; when omitted the
     *                                company's default unit is used.
     * @return BuyingContextInterface
     * @throws \Magento\Framework\Exception\LocalizedException When the customer
     *         is not an active member of the company, the unit is not the
     *         company's, or a guest cart is asked to buy as a company.
     * @throws \Magento\Framework\Exception\NoSuchEntityException When the
     *         company or the unit does not exist.
     */
    public function setContext(
        CartInterface $cart,
        ?int $companyId,
        ?int $companyUnitId = null
    ): BuyingContextInterface;

    /**
     * Read the cart's current buying context.
     *
     * @param CartInterface $cart
     * @return BuyingContextInterface
     */
    public function getContext(CartInterface $cart): BuyingContextInterface;
}
