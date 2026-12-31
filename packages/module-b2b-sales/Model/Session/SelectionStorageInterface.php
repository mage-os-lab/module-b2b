<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BSales\Model\Session;

/**
 * Minimal key/value store for the buying-context selection. It exists so the
 * selection logic does not bind to a concrete session: the default
 * implementation keeps the values on the customer session (so they persist
 * across requests and clear on logout), while tests use an in-memory double.
 */
interface SelectionStorageInterface
{
    /**
     * @return mixed
     */
    public function get(string $key);

    /**
     * @param mixed $value
     */
    public function set(string $key, $value): void;

    public function remove(string $key): void;
}
