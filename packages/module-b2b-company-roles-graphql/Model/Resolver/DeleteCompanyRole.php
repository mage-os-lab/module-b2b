<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompanyRolesGraphQl\Model\Resolver;

use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlAuthorizationException;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Exception\GraphQlNoSuchEntityException;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use MageOS\B2BCompanyRoles\Api\CompanyRoleRepositoryInterface;
use MageOS\B2BCompanyRolesGraphQl\Model\RoleGraphQlAuthorizer;

/**
 * Deletes a company role the authenticated customer administers. Template roles
 * (no company) are Admin-only and refused here. The permission grant cascades
 * away with the role (company_role_permission FK).
 */
class DeleteCompanyRole implements ResolverInterface
{
    public function __construct(
        private readonly RoleGraphQlAuthorizer $authorizer,
        private readonly CompanyRoleRepositoryInterface $roleRepository
    ) {
    }

    /**
     * @param mixed $context
     * @param array<string, mixed>|null $args
     * @return array{success: bool}
     */
    public function resolve(Field $field, $context, ResolveInfo $info, ?array $value = null, ?array $args = null)
    {
        $customerId = $this->authorizer->requireCustomerId($context);

        $roleId = (int) ($args['input']['id'] ?? 0);
        if ($roleId === 0) {
            throw new GraphQlInputException(__('id is required.'));
        }

        try {
            $role = $this->roleRepository->get($roleId);
        } catch (NoSuchEntityException $e) {
            throw new GraphQlNoSuchEntityException(__('No company role with id "%1".', $roleId));
        }

        $companyId = $role->getCompanyId();
        if ($companyId === null) {
            throw new GraphQlAuthorizationException(
                __('Template roles are managed from the Admin, not the storefront.')
            );
        }

        $this->authorizer->assertCanManage($customerId, $companyId);

        return ['success' => $this->roleRepository->delete($role)];
    }
}
