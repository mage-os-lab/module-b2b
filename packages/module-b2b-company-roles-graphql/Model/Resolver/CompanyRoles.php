<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompanyRolesGraphQl\Model\Resolver;

use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use MageOS\B2BCompanyRoles\Api\CompanyRoleRepositoryInterface;
use MageOS\B2BCompanyRoles\Api\Data\CompanyRoleInterface;
use MageOS\B2BCompanyRolesGraphQl\Model\CompanyRoleFormatter;
use MageOS\B2BCompanyRolesGraphQl\Model\RoleGraphQlAuthorizer;

/**
 * Lists the roles defined for a company, for an authenticated member who holds
 * manage_roles on it.
 */
class CompanyRoles implements ResolverInterface
{
    public function __construct(
        private readonly RoleGraphQlAuthorizer $authorizer,
        private readonly CompanyRoleRepositoryInterface $roleRepository,
        private readonly SearchCriteriaBuilder $searchCriteriaBuilder,
        private readonly CompanyRoleFormatter $formatter
    ) {
    }

    /**
     * @param mixed $context
     * @param array<string, mixed>|null $args
     * @return array<int, array<string, mixed>>
     */
    public function resolve(Field $field, $context, ResolveInfo $info, ?array $value = null, ?array $args = null)
    {
        $customerId = $this->authorizer->requireCustomerId($context);
        $companyId = (int) ($args['companyId'] ?? 0);

        if ($companyId === 0) {
            throw new GraphQlInputException(__('companyId is required.'));
        }

        $this->authorizer->assertCanManage($customerId, $companyId);

        $criteria = $this->searchCriteriaBuilder
            ->addFilter(CompanyRoleInterface::COMPANY_ID, $companyId)
            ->create();

        $roles = [];
        foreach ($this->roleRepository->getList($criteria)->getItems() as $role) {
            /** @var CompanyRoleInterface $role */
            $roles[] = $this->formatter->format($role);
        }

        return $roles;
    }
}
