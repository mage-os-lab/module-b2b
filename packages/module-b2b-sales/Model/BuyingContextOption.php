<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BSales\Model;

/**
 * One choice in the buying-context selector: the personal (B2C) option, or a
 * company the customer is an active member of. A null company id is the personal
 * option. `isCurrent` marks the option the customer has selected this session.
 */
class BuyingContextOption
{
    public function __construct(
        private readonly ?int $companyId,
        private readonly string $label,
        private readonly bool $isPersonal,
        private readonly bool $isCurrent
    ) {
    }

    public function getCompanyId(): ?int
    {
        return $this->companyId;
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    public function isPersonal(): bool
    {
        return $this->isPersonal;
    }

    public function isCurrent(): bool
    {
        return $this->isCurrent;
    }
}
