<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Ui\Component\Listing\Column;

use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\UiComponent\ContextInterface;
use Magento\Framework\View\Element\UiComponentFactory;
use Magento\Ui\Component\Listing\Columns\Column;

/**
 * Per-row Edit / Delete links for the member grid.
 */
class MemberActions extends Column
{
    private const EDIT_URL = 'b2bcompany/member/edit';
    private const DELETE_URL = 'b2bcompany/member/delete';

    /**
     * @param array<string, mixed> $components
     * @param array<string, mixed> $data
     */
    public function __construct(
        ContextInterface $context,
        UiComponentFactory $uiComponentFactory,
        private readonly UrlInterface $urlBuilder,
        array $components = [],
        array $data = []
    ) {
        parent::__construct($context, $uiComponentFactory, $components, $data);
    }

    /**
     * @param array<string, mixed> $dataSource
     * @return array<string, mixed>
     */
    public function prepareDataSource(array $dataSource): array
    {
        if (!isset($dataSource['data']['items'])) {
            return $dataSource;
        }

        $name = $this->getData('name');
        foreach ($dataSource['data']['items'] as &$item) {
            if (!isset($item['member_id'])) {
                continue;
            }

            $id = (int) $item['member_id'];
            $item[$name]['edit'] = [
                'href' => $this->urlBuilder->getUrl(self::EDIT_URL, ['member_id' => $id]),
                'label' => __('Edit'),
            ];
            $item[$name]['delete'] = [
                'href' => $this->urlBuilder->getUrl(self::DELETE_URL, ['member_id' => $id]),
                'label' => __('Delete'),
                'confirm' => [
                    'title' => __('Delete member #%1', $id),
                    'message' => __('Are you sure you want to delete this membership?'),
                ],
                'post' => true,
            ];
        }

        return $dataSource;
    }
}
