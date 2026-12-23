<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompanyGraphQl\Model\Resolver;

use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use MageOS\B2BCompany\Api\CompanyUnitRepositoryInterface;
use MageOS\B2BCompany\Api\Data\CompanyUnitInterface;
use MageOS\B2BCompany\Api\FieldVisibilityInterface;

/**
 * Units of a company. Reachable only through a Company the entry resolver
 * already authorized for this customer, so no extra ownership check is needed
 * here. Read-only: creating or editing units is admin-tier, and with only the
 * flat default unit and no hierarchy honoured yet there is nothing a customer
 * mutation should do.
 */
class CompanyUnits implements ResolverInterface
{
    public function __construct(
        private readonly CompanyUnitRepositoryInterface $unitRepository,
        private readonly SearchCriteriaBuilder $searchCriteriaBuilder,
        private readonly FieldVisibilityInterface $fieldVisibility
    ) {
    }

    /**
     * @param mixed $context
     * @param array<string, mixed>|null $value
     * @return array<int, array<string, mixed>>
     */
    public function resolve(Field $field, $context, ResolveInfo $info, ?array $value = null, ?array $args = null)
    {
        if (!isset($value['model_id'])) {
            throw new GraphQlInputException(__('The company is not available to resolve its units.'));
        }

        $criteria = $this->searchCriteriaBuilder
            ->addFilter(CompanyUnitInterface::COMPANY_ID, (int) $value['model_id'])
            ->create();

        $units = [];
        foreach ($this->unitRepository->getList($criteria)->getItems() as $unit) {
            /** @var CompanyUnitInterface $unit */
            $attributes = $this->fieldVisibility->filterReadable(
                'company_unit',
                [
                    'name' => $unit->getName(),
                    'is_default' => $unit->isDefault(),
                ],
                FieldVisibilityInterface::AUDIENCE_CUSTOMER
            );
            $units[] = ['id' => (int) $unit->getUnitId()] + $attributes;
        }

        return $units;
    }
}
