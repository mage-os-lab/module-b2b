<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Block\Adminhtml\Member\Edit;

use Magento\Framework\View\Element\UiComponent\Control\ButtonProviderInterface;

class DeleteButton extends GenericButton implements ButtonProviderInterface
{
    /**
     * @return array<string, mixed>
     */
    public function getButtonData(): array
    {
        if (!$this->getMemberId()) {
            return [];
        }

        return [
            'label' => __('Delete Member'),
            'class' => 'delete',
            'on_click' => sprintf(
                "deleteConfirm('%s', '%s');",
                __('Are you sure you want to delete this membership?'),
                $this->getUrl('*/*/delete', ['member_id' => $this->getMemberId()])
            ),
            'sort_order' => 20,
        ];
    }
}
