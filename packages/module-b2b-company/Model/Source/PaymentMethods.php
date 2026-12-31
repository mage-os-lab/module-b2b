<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Model\Source;

use Magento\Framework\Data\OptionSourceInterface;
use Magento\Payment\Model\Config as PaymentConfig;

/**
 * Active payment methods, for the company allow-list multiselect.
 *
 * Lists the methods currently enabled in the store so an admin picks from what
 * can actually be used; the allow-list stores plain codes, so a method that is
 * later disabled and re-enabled keeps working.
 */
class PaymentMethods implements OptionSourceInterface
{
    public function __construct(
        private readonly PaymentConfig $paymentConfig
    ) {
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public function toOptionArray(): array
    {
        $options = [];
        foreach ($this->paymentConfig->getActiveMethods() as $code => $method) {
            $title = (string) $method->getTitle();
            $options[] = [
                'value' => (string) $code,
                'label' => $title !== '' ? $title : (string) $code,
            ];
        }

        usort($options, static fn (array $a, array $b): int => strcmp($a['label'], $b['label']));

        return $options;
    }
}
