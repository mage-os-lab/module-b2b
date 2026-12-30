<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BSales\Model\Session;

/**
 * The customer's chosen buying option for this storefront session — personal, or
 * a company with a unit (Gregor: "the selection lives in the customer session").
 * It is the source of truth; the cart only carries a stamped copy. Stored through
 * SelectionStorageInterface (the customer session by default) so it survives
 * across requests and clears on logout. A "set" marker distinguishes "chose
 * personal" (company id null, but chosen) from "has not chosen yet" (no marker),
 * so the default-resolution seam only diverges from native behaviour once the
 * customer has actually picked.
 */
class BuyingContextSelection
{
    private const KEY_SET = 'b2b_buying_context_selected';
    private const KEY_COMPANY_ID = 'b2b_buying_context_company_id';
    private const KEY_UNIT_ID = 'b2b_buying_context_unit_id';

    public function __construct(
        private readonly SelectionStorageInterface $storage
    ) {
    }

    public function setSelection(?int $companyId, ?int $companyUnitId): void
    {
        $this->storage->set(self::KEY_SET, true);
        $this->storage->set(self::KEY_COMPANY_ID, $companyId);
        $this->storage->set(self::KEY_UNIT_ID, $companyUnitId);
    }

    public function hasSelection(): bool
    {
        return (bool) $this->storage->get(self::KEY_SET);
    }

    public function getCompanyId(): ?int
    {
        return $this->readInt(self::KEY_COMPANY_ID);
    }

    public function getUnitId(): ?int
    {
        return $this->readInt(self::KEY_UNIT_ID);
    }

    public function clear(): void
    {
        $this->storage->remove(self::KEY_SET);
        $this->storage->remove(self::KEY_COMPANY_ID);
        $this->storage->remove(self::KEY_UNIT_ID);
    }

    private function readInt(string $key): ?int
    {
        $value = $this->storage->get($key);

        return ($value === null || $value === '') ? null : (int) $value;
    }
}
