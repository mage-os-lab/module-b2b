<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Block\Adminhtml\Company\Edit;

use Magento\Backend\Block\Widget\Context;

/**
 * Shared helpers for the company form toolbar buttons.
 */
class GenericButton
{
    public function __construct(
        protected readonly Context $context
    ) {
    }

    public function getCompanyId(): ?int
    {
        $id = $this->context->getRequest()->getParam('entity_id');

        return $id ? (int) $id : null;
    }

    public function getUrl(string $route = '', array $params = []): string
    {
        return $this->context->getUrlBuilder()->getUrl($route, $params);
    }
}
