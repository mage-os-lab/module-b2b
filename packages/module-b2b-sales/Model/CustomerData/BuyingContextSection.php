<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BSales\Model\CustomerData;

use Magento\Customer\CustomerData\SectionSourceInterface;
use Magento\Framework\UrlInterface;
use MageOS\B2BSales\Model\BuyingContextOptions;

/**
 * Per-customer buying-context data for the FPC-safe header switcher.
 *
 * The header markup is full-page cached and shared across customers, so the
 * switcher's options and current selection are delivered here (via the
 * customer-data section endpoint) and rendered client-side instead.
 */
class BuyingContextSection implements SectionSourceInterface
{
    public function __construct(
        private readonly BuyingContextOptions $options,
        private readonly UrlInterface $url
    ) {
    }

    /**
     * @inheritDoc
     *
     * @return array<string, mixed>
     */
    public function getSectionData(): array
    {
        $options = [];
        $currentValue = '';

        foreach ($this->options->getForCurrentCustomer() as $option) {
            $value = $option->getCompanyId() === null ? '' : (string) $option->getCompanyId();
            $options[] = [
                'label' => $option->getLabel(),
                'value' => $value,
            ];

            if ($option->isCurrent()) {
                $currentValue = $value;
            }
        }

        return [
            'options' => $options,
            'currentValue' => $currentValue,
            'applyUrl' => $this->url->getUrl('b2b/context/apply'),
        ];
    }
}
