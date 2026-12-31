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
 * Per-row Edit / Close links for the company grid.
 */
class CompanyActions extends Column
{
    private const EDIT_URL = 'b2bcompany/company/edit';
    private const CLOSE_URL = 'b2bcompany/company/close';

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
            if (!isset($item['entity_id'])) {
                continue;
            }

            $id = (int) $item['entity_id'];
            $item[$name]['edit'] = [
                'href' => $this->urlBuilder->getUrl(self::EDIT_URL, ['entity_id' => $id]),
                'label' => __('Edit'),
            ];
            $item[$name]['close'] = [
                'href' => $this->urlBuilder->getUrl(self::CLOSE_URL, ['entity_id' => $id]),
                'label' => __('Close'),
                'confirm' => [
                    'title' => __('Close "%1"', $item['name'] ?? $id),
                    'message' => __('Close this company? It can no longer place orders and is hidden from its buyers. Records and past orders are kept; you can approve it again later.'),
                ],
                'post' => true,
            ];
        }

        return $dataSource;
    }
}
