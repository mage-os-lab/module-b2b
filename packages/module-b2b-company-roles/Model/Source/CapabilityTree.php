<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompanyRoles\Model\Source;

use Magento\Framework\Data\OptionSourceInterface;
use MageOS\B2BCompanyRoles\Model\CapabilityRegistry;

/**
 * Grouped capability options for the role form's tree picker. Each group becomes
 * an optgroup-shaped node (its tokens nested under `value`), the shape Magento's
 * UI select/multiselect components already preserve — so the tree is drawn from
 * the same declared vocabulary without any storage change.
 */
class CapabilityTree implements OptionSourceInterface
{
    public function __construct(
        private readonly CapabilityRegistry $registry
    ) {
    }

    /**
     * @return array<int, array{label: string, value: array<int, array{value: string, label: string}>}>
     */
    public function toOptionArray(): array
    {
        $groups = [];
        foreach ($this->registry->getGroups() as $group => $tokens) {
            $children = [];
            foreach ($tokens as $token => $label) {
                $children[] = ['value' => (string) $token, 'label' => (string) $label];
            }

            $groups[] = ['label' => (string) $group, 'value' => $children];
        }

        return $groups;
    }
}
