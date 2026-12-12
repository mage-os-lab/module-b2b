<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Model\Member;

use Magento\Ui\DataProvider\AbstractDataProvider;
use MageOS\B2BCompany\Api\Data\CompanyMemberInterface;
use MageOS\B2BCompany\Model\ResourceModel\CompanyMember\CollectionFactory;

/**
 * Data source for the invite form — it creates a membership, it never edits
 * one, so there is no record to preload; it only seeds field defaults.
 */
class InviteDataProvider extends AbstractDataProvider
{
    /**
     * @param array<string, mixed> $meta
     * @param array<string, mixed> $data
     */
    public function __construct(
        string $name,
        string $primaryFieldName,
        string $requestFieldName,
        CollectionFactory $collectionFactory,
        array $meta = [],
        array $data = []
    ) {
        $this->collection = $collectionFactory->create();

        parent::__construct($name, $primaryFieldName, $requestFieldName, $meta, $data);
    }

    /**
     * Seed defaults for the new-membership form. The form reads a new record's
     * values from the '' key (see Magento\Ui\Component\Form::getDataSourceData).
     *
     * @return array<string, array<string, mixed>>
     */
    public function getData(): array
    {
        return [
            '' => [
                'role_code' => CompanyMemberInterface::ROLE_BUYER,
            ],
        ];
    }
}
