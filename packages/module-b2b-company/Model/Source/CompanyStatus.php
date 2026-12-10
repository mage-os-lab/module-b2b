<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Model\Source;

use Magento\Framework\Data\OptionSourceInterface;
use MageOS\B2BCompany\Model\CompanyStatus as Status;

/**
 * Company status options for the admin grid column and the form select.
 */
class CompanyStatus implements OptionSourceInterface
{
    /**
     * @return array<int, array{value: int, label: \Magento\Framework\Phrase}>
     */
    public function toOptionArray(): array
    {
        $options = [];
        foreach (Status::all() as $value => $label) {
            $options[] = ['value' => $value, 'label' => __($label)];
        }

        return $options;
    }
}
