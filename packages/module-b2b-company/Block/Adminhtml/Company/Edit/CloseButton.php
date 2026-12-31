<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Block\Adminhtml\Company\Edit;

use Magento\Framework\View\Element\UiComponent\Control\ButtonProviderInterface;

class CloseButton extends GenericButton implements ButtonProviderInterface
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
            'label' => __('Close Company'),
            'class' => 'delete',
            // Third arg makes deleteConfirm POST (the Close controller is POST-only);
            // without it the helper does a GET and the action 404s.
            'on_click' => sprintf(
                'deleteConfirm(\'%s\', \'%s\', {"data": {}})',
                __('Close this company? It can no longer place orders and is hidden from its buyers. Records and past orders are kept; you can approve it again later.'),
                $this->getCloseUrl()
            ),
            'sort_order' => 20,
        ];
    }

    private function getCloseUrl(): string
    {
        return $this->getUrl('*/*/close', ['entity_id' => $this->getCompanyId()]);
    }
}
