<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompanyRoles\Block\Adminhtml\Role\Edit;

use Magento\Framework\View\Element\UiComponent\Control\ButtonProviderInterface;

class DeleteButton extends GenericButton implements ButtonProviderInterface
{
    /**
     * @return array<string, mixed>
     */
    public function getButtonData(): array
    {
        if (!$this->getRoleId()) {
            return [];
        }

        return [
            'label' => __('Delete Role'),
            'class' => 'delete',
            'on_click' => sprintf(
                "deleteConfirm('%s', '%s');",
                __('Are you sure you want to delete this role?'),
                $this->getUrl('*/*/delete', ['role_id' => $this->getRoleId()])
            ),
            'sort_order' => 20,
        ];
    }
}
