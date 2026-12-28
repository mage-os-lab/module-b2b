<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BSales\Model;

use MageOS\B2BSales\Api\Data\BuyingContextInterface;

/**
 * Immutable buying-context value object.
 */
class BuyingContext implements BuyingContextInterface
{
    public function __construct(
        private readonly ?int $companyId = null,
        private readonly ?int $companyUnitId = null,
        private readonly ?int $companyMemberId = null
    ) {
    }

    public function getCompanyId(): ?int
    {
        return $this->companyId;
    }

    public function getCompanyUnitId(): ?int
    {
        return $this->companyUnitId;
    }

    public function getCompanyMemberId(): ?int
    {
        return $this->companyMemberId;
    }

    public function isPersonal(): bool
    {
        return $this->companyId === null;
    }
}
