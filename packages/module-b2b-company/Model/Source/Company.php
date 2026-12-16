<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Model\Source;

use Magento\Framework\Data\OptionSourceInterface;
use MageOS\B2BCompany\Model\ResourceModel\Company\CollectionFactory;

/**
 * Company options (id => name) for the member grid/form and the invite form.
 */
class Company implements OptionSourceInterface
{
    public function __construct(
        private readonly CollectionFactory $companyCollectionFactory
    ) {
    }

    /**
     * @return array<int, array{value: int, label: string}>
     */
    public function toOptionArray(): array
    {
        $options = [];
        $collection = $this->companyCollectionFactory->create();
        foreach ($collection->getItems() as $company) {
            $options[] = [
                'value' => (int) $company->getId(),
                'label' => sprintf('%s (#%d)', (string) $company->getData('name'), (int) $company->getId()),
            ];
        }

        return $options;
    }
}
