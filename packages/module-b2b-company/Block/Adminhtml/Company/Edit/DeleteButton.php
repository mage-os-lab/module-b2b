<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Block\Adminhtml\Company\Edit;

use Magento\Framework\View\Element\UiComponent\Control\ButtonProviderInterface;

class DeleteButton extends GenericButton implements ButtonProviderInterface
{
    /**
     * @return array<string, mixed>
     */
    public function getButtonData(): array
    {
        if (!$this->getCompanyId()) {
            return [];
        }

        return [
            'label' => __('Delete Company'),
            'class' => 'delete',
            'on_click' => sprintf("deleteConfirm('%s', '%s');", __('Are you sure you want to delete this company?'), $this->getDeleteUrl()),
            'sort_order' => 20,
        ];
    }

    private function getDeleteUrl(): string
    {
        return $this->getUrl('*/*/delete', ['entity_id' => $this->getCompanyId()]);
    }
}
