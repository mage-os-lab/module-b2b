<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BSales\Model\Session;

use Magento\Customer\Model\Session as CustomerSession;

/**
 * Keeps the buying-context selection on the customer session. get/set/remove map
 * to the session's data store: getData is a real method, while setData/unsetData
 * are routed through SessionManager::__call to the underlying storage object, so
 * the values live in the persisted session and clear with it on logout.
 */
class CustomerSessionSelectionStorage implements SelectionStorageInterface
{
    public function __construct(
        private readonly CustomerSession $customerSession
    ) {
    }

    public function get(string $key)
    {
        return $this->customerSession->getData($key);
    }

    public function set(string $key, $value): void
    {
        $this->customerSession->setData($key, $value);
    }

    public function remove(string $key): void
    {
        $this->customerSession->unsetData($key);
    }
}
