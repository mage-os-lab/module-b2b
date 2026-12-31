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
 * Resolves, sets and reads the buying context of a cart.
 *
 * Each buying option — personal, or a company (with a unit) — has its own active
 * cart; items never move between them (Gregor's rule 3). getCartForContext
 * returns the customer's cart for an option, creating it if there is none. The
 * cart's company / unit / member columns are the context stamped on it;
 * applying a company context validates that the customer may buy as it (an
 * approved company on its website, an active member, an open unit). B2B does not
 * change the customer group — company pricing comes later from PriceList.
 */
interface BuyingContextManagementInterface
{
    /**
     * The customer's active cart for a buying option, created if none exists.
     *
     * The option is personal (null company) or a company with an optional unit.
     * The returned cart carries the context and has been repriced.
     *
     * @param int $customerId The customer the cart belongs to.
     * @param int $storeId The store the cart is for.
     * @param int|null $companyId Company to buy as, or null for a personal cart.
     * @param int|null $companyUnitId Unit within the company; the default unit when omitted.
     * @return CartInterface
     * @throws \Magento\Framework\Exception\LocalizedException Invalid selection.
     * @throws \Magento\Framework\Exception\NoSuchEntityException Company, unit or customer missing.
     */
    public function getCartForContext(
        int $customerId,
        int $storeId,
        ?int $companyId,
        ?int $companyUnitId = null
    ): CartInterface;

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
