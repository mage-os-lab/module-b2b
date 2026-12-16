<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Model\Source;

use Magento\Customer\Model\ResourceModel\Group\CollectionFactory;
use Magento\Framework\Data\OptionSourceInterface;

/**
 * Native customer group options for the company form.
 *
 * NOTE: per Gregor's model a company's customer_group_id is a shared PRICE group
 * only, never membership — and the coupling itself is still under discussion
 * (issue #8 / forthcoming ADR). This source just lists the real groups so the
 * admin isn't typing raw ids; the semantics are settled separately.
 */
class CustomerGroup implements OptionSourceInterface
{
    public function __construct(
        private readonly CollectionFactory $groupCollectionFactory
    ) {
    }

    /**
     * @return array<int, array{value: int|string, label: string}>
     */
    public function toOptionArray(): array
    {
        return $this->groupCollectionFactory->create()->toOptionArray();
    }
}
