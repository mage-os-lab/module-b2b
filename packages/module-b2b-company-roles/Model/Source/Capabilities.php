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
 * Capability token options for the role form's resources multiselect, drawn
 * from the registry so the picker only ever offers declared capabilities.
 */
class Capabilities implements OptionSourceInterface
{
    public function __construct(
        private readonly CapabilityRegistry $registry
    ) {
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public function toOptionArray(): array
    {
        $options = [];
        foreach ($this->registry->getFlat() as $token => $label) {
            $options[] = ['value' => $token, 'label' => $label];
        }

        return $options;
    }
}
