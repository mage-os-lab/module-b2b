<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BSales\Api\Data;

/**
 * The context a cart (and the order it becomes) is placed in: the company,
 * unit and membership the customer is buying as — or a personal context, when
 * there is no company (an ordinary B2C cart).
 */
interface BuyingContextInterface
{
    /**
     * The company being bought as, or null for a personal cart.
     */
    public function getCompanyId(): ?int;

    /**
     * The unit within the company the cart is attached to, or null.
     */
    public function getCompanyUnitId(): ?int;

    /**
     * The customer's membership in the company, or null.
     */
    public function getCompanyMemberId(): ?int;

    /**
     * True when the cart has no company — a personal (B2C) cart.
     */
    public function isPersonal(): bool;
}
