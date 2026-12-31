<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BSales\Block\Context;

use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use MageOS\B2BSales\Model\BuyingContextOption;
use MageOS\B2BSales\Model\BuyingContextOptions;

/**
 * Renders the buying-context selector page. It only exposes data; all the rules
 * (which options exist, which is current) live in BuyingContextOptions, and the
 * switch itself is a POST to the Apply controller.
 */
class Selector extends Template
{
    public function __construct(
        Context $context,
        private readonly BuyingContextOptions $options,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * @return BuyingContextOption[]
     */
    public function getOptions(): array
    {
        return $this->options->getForCurrentCustomer();
    }

    public function hasOptions(): bool
    {
        return $this->getOptions() !== [];
    }

    public function getApplyUrl(): string
    {
        return $this->getUrl('b2b/context/apply');
    }

    /**
     * Form value for an option: empty string is the personal option.
     */
    public function getOptionValue(BuyingContextOption $option): string
    {
        return $option->getCompanyId() === null ? '' : (string) $option->getCompanyId();
    }
}
