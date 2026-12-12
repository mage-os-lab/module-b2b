<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Model\Source;

use Magento\Framework\Data\OptionSourceInterface;
use MageOS\B2BCompany\Api\Data\CompanyMemberInterface;

/**
 * Base member role options (admin / buyer). Granular per-unit roles land in V2.
 */
class MemberRole implements OptionSourceInterface
{
    /**
     * @return array<int, array{value: string, label: \Magento\Framework\Phrase}>
     */
    public function toOptionArray(): array
    {
        return [
            ['value' => CompanyMemberInterface::ROLE_ADMIN, 'label' => __('Admin')],
            ['value' => CompanyMemberInterface::ROLE_BUYER, 'label' => __('Buyer')],
        ];
    }
}
