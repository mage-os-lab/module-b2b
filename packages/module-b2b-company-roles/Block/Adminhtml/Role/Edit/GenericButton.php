<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompanyRoles\Block\Adminhtml\Role\Edit;

use Magento\Backend\Block\Widget\Context;

/**
 * Shared helpers for the role form toolbar buttons.
 */
class GenericButton
{
    public function __construct(
        protected readonly Context $context
    ) {
    }

    public function getRoleId(): ?int
    {
        $id = $this->context->getRequest()->getParam('role_id');

        return $id ? (int) $id : null;
    }

    public function getUrl(string $route = '', array $params = []): string
    {
        return $this->context->getUrlBuilder()->getUrl($route, $params);
    }
}
