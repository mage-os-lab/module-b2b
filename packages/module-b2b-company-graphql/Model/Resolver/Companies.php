<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompanyGraphQl\Model\Resolver;

use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlAuthorizationException;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use MageOS\B2BCompany\Api\CompanyMemberRepositoryInterface;
use MageOS\B2BCompany\Api\CompanyRepositoryInterface;
use MageOS\B2BCompany\Api\Data\CompanyInterface;
use MageOS\B2BCompany\Api\Data\CompanyMemberInterface;
use MageOS\B2BCompany\Api\FieldVisibilityInterface;
use MageOS\B2BCompany\Model\MemberStatus;

/**
 * Entry point and ownership gate: resolves the companies the authenticated
 * customer is an *active* member of, and nothing else. There is deliberately no
 * `company(id:)` entry — a customer can only ever reach companies via their own
 * memberships, so the child resolvers (members, addresses) inherit that scope.
 */
class Companies implements ResolverInterface
{
    public function __construct(
        private readonly CompanyMemberRepositoryInterface $memberRepository,
        private readonly CompanyRepositoryInterface $companyRepository,
        private readonly SearchCriteriaBuilder $searchCriteriaBuilder,
        private readonly FieldVisibilityInterface $fieldVisibility
    ) {
    }

    /**
     * @param mixed $context
     * @return array<int, array<string, mixed>>
     * @throws GraphQlAuthorizationException
     */
    public function resolve(Field $field, $context, ResolveInfo $info, ?array $value = null, ?array $args = null)
    {
        $customerId = $this->requireCustomer($context);

        $criteria = $this->searchCriteriaBuilder
            ->addFilter(CompanyMemberInterface::CUSTOMER_ID, $customerId)
            ->addFilter(CompanyMemberInterface::STATUS, MemberStatus::ACTIVE)
            ->create();

        $companies = [];
        foreach ($this->memberRepository->getList($criteria)->getItems() as $member) {
            /** @var CompanyMemberInterface $member */
            $companyId = (int) $member->getCompanyId();
            if (isset($companies[$companyId])) {
                continue;
            }
            try {
                $companies[$companyId] = $this->flatten($this->companyRepository->get($companyId));
            } catch (NoSuchEntityException) {
                // Membership points at a company that no longer exists; skip it.
                continue;
            }
        }

        return array_values($companies);
    }

    /**
     * @param mixed $context
     * @throws GraphQlAuthorizationException
     */
    private function requireCustomer($context): int
    {
        $extension = $context->getExtensionAttributes();
        if ($extension === null || $extension->getIsCustomer() === false) {
            throw new GraphQlAuthorizationException(
                __('The current customer is not authorized to access company data.')
            );
        }

        return (int) $context->getUserId();
    }

    /**
     * The entity's customer-facing attributes run through FieldVisibility, so a
     * field reaches the response only if it is declared customer-readable. This
     * is default-deny by declaration, not by what this method happens to list:
     * add an admin-tier field here and it is stripped rather than leaked.
     * Identity keys are not fields, so they stay out of the filter.
     *
     * @return array<string, mixed>
     */
    private function flatten(CompanyInterface $company): array
    {
        $attributes = $this->fieldVisibility->filterReadable(
            'company',
            [
                'name' => (string) $company->getName(),
                'email' => $company->getEmail(),
            ],
            FieldVisibilityInterface::AUDIENCE_CUSTOMER
        );

        return [
            'id' => (int) $company->getEntityId(),
            // Carried for the child resolvers; not part of the Company type.
            'model_id' => (int) $company->getEntityId(),
            // The loaded entity, so the custom-attributes resolver can read its
            // extension attributes without a second load. Not a Company field.
            'model' => $company,
        ] + $attributes;
    }
}
