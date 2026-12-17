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
use MageOS\B2BCompany\Api\CompanyAddressRepositoryInterface;
use MageOS\B2BCompany\Api\Data\CompanyAddressInterface;
use MageOS\B2BCompany\Api\FieldVisibilityInterface;

/**
 * Addresses owned by a company. Reachable only through a Company the entry
 * resolver already authorized for this customer.
 */
class CompanyAddresses implements ResolverInterface
{
    public function __construct(
        private readonly CompanyAddressRepositoryInterface $addressRepository,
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
            throw new GraphQlInputException(__('The company is not available to resolve its addresses.'));
        }

        $criteria = $this->searchCriteriaBuilder
            ->addFilter(CompanyAddressInterface::COMPANY_ID, (int) $value['model_id'])
            ->create();

        $addresses = [];
        foreach ($this->addressRepository->getList($criteria)->getItems() as $address) {
            /** @var CompanyAddressInterface $address */
            $attributes = $this->fieldVisibility->filterReadable(
                'company_address',
                [
                    'type' => $address->getType(),
                    'street' => $address->getStreet(),
                    'city' => $address->getCity(),
                    'region' => $address->getRegion(),
                    'postcode' => $address->getPostcode(),
                    'country_id' => $address->getCountryId(),
                    'telephone' => $address->getTelephone(),
                ],
                FieldVisibilityInterface::AUDIENCE_CUSTOMER
            );
            $addresses[] = ['id' => (int) $address->getAddressId()] + $attributes;
        }

        return $addresses;
    }
}
