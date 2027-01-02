<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Model\Company;

use Magento\Framework\App\RequestInterface;
use Magento\Ui\Component\Form\Element\MultiSelect;
use Magento\Ui\Component\Form\Field;
use Magento\Ui\Component\Form\Fieldset;
use Magento\Ui\DataProvider\AbstractDataProvider;
use MageOS\B2BCompany\Api\CompanyPaymentMethodManagementInterface;
use MageOS\B2BCompany\Api\CompanyUnitManagementInterface;
use MageOS\B2BCompany\Api\Data\CompanyUnitInterface;
use MageOS\B2BCompany\Model\CompanyUnitManagement;
use MageOS\B2BCompany\Model\ResourceModel\Company\Collection;
use MageOS\B2BCompany\Model\ResourceModel\Company\CollectionFactory;
use MageOS\B2BCompany\Model\Source\PaymentMethods;

/**
 * Feeds the company admin form with the record being edited (empty on "New").
 *
 * Besides the company's own columns it supplies the payment-method allow-lists:
 * the company-wide one as `payment_methods`, and one field per active unit under
 * the generated "Per-Unit Payment Methods" fieldset — see {@see getMeta()}.
 */
class DataProvider extends AbstractDataProvider
{
    /**
     * Prefix for a per-unit allow-list field; the unit id is appended. Shared
     * with the Save controller so a posted field maps back to its unit.
     */
    public const UNIT_FIELD_PREFIX = 'unit_payment_method_';

    /**
     * Hidden field carrying the comma-separated ids of the units the form is
     * presenting. Shared with the Save controller so it only writes the units
     * that were actually on the form — a unit activated after the form loaded
     * (so it has no field here) keeps its own allow-list instead of being
     * cleared. Lives in the always-open "general" fieldset so it is always
     * submitted, unlike the collapsible per-unit fields.
     */
    public const UNIT_FIELDS_MARKER = 'unit_payment_methods_present';

    /**
     * @var array<int, array<string, mixed>>|null
     */
    private ?array $loadedData = null;

    /**
     * @param array<string, mixed> $meta
     * @param array<string, mixed> $data
     */
    public function __construct(
        string $name,
        string $primaryFieldName,
        string $requestFieldName,
        CollectionFactory $collectionFactory,
        private readonly CompanyPaymentMethodManagementInterface $paymentMethods,
        private readonly CompanyUnitManagementInterface $unitManagement,
        private readonly PaymentMethods $paymentMethodsSource,
        private readonly RequestInterface $request,
        array $meta = [],
        array $data = []
    ) {
        /** @var Collection $collection */
        $collection = $collectionFactory->create();
        $this->collection = $collection;

        parent::__construct($name, $primaryFieldName, $requestFieldName, $meta, $data);
    }

    /**
     * The form field name carrying a unit's own allow-list.
     */
    public static function unitField(int $unitId): string
    {
        return self::UNIT_FIELD_PREFIX . $unitId;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getData(): array
    {
        if ($this->loadedData !== null) {
            return $this->loadedData;
        }

        $this->loadedData = [];
        foreach ($this->collection->getItems() as $company) {
            $companyId = (int) $company->getId();
            $data = $company->getData();
            $data['payment_methods'] = $this->paymentMethods->getConfiguredMethodCodes($companyId);

            $unitIds = [];
            foreach ($this->unitManagement->getUnits($companyId) as $unit) {
                $unitId = (int) $unit->getUnitId();
                $unitIds[] = $unitId;
                $data[self::unitField($unitId)] = $this->paymentMethods->getConfiguredMethodCodes($companyId, $unitId);
            }
            $data[self::UNIT_FIELDS_MARKER] = implode(',', $unitIds);

            $this->loadedData[$companyId] = $data;
        }

        return $this->loadedData;
    }

    /**
     * @return array<string, mixed>
     */
    public function getMeta(): array
    {
        $meta = parent::getMeta();

        $companyId = (int) $this->request->getParam($this->requestFieldName);
        if ($companyId === 0) {
            // New company: it has no units yet (its default is created on save).
            return $meta;
        }

        $units = $this->unitManagement->getUnits($companyId);
        if ($units === []) {
            return $meta;
        }

        $meta['unit_payment_methods'] = $this->unitFieldsetMeta($units);

        return $meta;
    }

    /**
     * The generated "Per-Unit Payment Methods" fieldset: one multiselect per unit,
     * labelled by the unit (the default marked), offering the store's active
     * methods — the same source as the company-wide field.
     *
     * @param CompanyUnitInterface[] $units
     * @return array<string, mixed>
     */
    private function unitFieldsetMeta(array $units): array
    {
        $options = $this->paymentMethodsSource->toOptionArray();

        $fields = [];
        $sortOrder = 10;
        foreach ($units as $unit) {
            $unitId = (int) $unit->getUnitId();
            // Mark the default unit, but skip the marker when its name already
            // says it (the auto-created default is literally named "Default").
            $name = $unit->getName();
            $label = ($unit->isDefault() && strcasecmp($name, CompanyUnitManagement::DEFAULT_UNIT_NAME) !== 0)
                ? __('%1 (Default)', $name)
                : $name;

            $fields[self::unitField($unitId)] = [
                'arguments' => [
                    'data' => [
                        'config' => [
                            'componentType' => Field::NAME,
                            'formElement' => MultiSelect::NAME,
                            'dataType' => 'text',
                            'label' => $label,
                            'options' => $options,
                            'notice' => __('Overrides the company-wide list for this unit. Leave empty to inherit it.'),
                            'sortOrder' => $sortOrder,
                        ],
                    ],
                ],
            ];
            $sortOrder += 10;
        }

        return [
            'arguments' => [
                'data' => [
                    'config' => [
                        'componentType' => Fieldset::NAME,
                        'label' => __('Per-Unit Payment Methods'),
                        'collapsible' => true,
                        'opened' => false,
                        'sortOrder' => 60,
                    ],
                ],
            ],
            'children' => $fields,
        ];
    }
}
