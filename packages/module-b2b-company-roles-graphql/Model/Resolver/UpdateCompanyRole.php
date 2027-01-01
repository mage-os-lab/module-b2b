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
use MageOS\B2BCompany\Model\BaseRolePermissions;
use MageOS\B2BCompanyRoles\Api\CompanyRoleRepositoryInterface;
use MageOS\B2BCompanyRolesGraphQl\Model\CompanyRoleFormatter;
use MageOS\B2BCompanyRolesGraphQl\Model\ResourceValidator;
use MageOS\B2BCompanyRolesGraphQl\Model\RoleGraphQlAuthorizer;

/**
 * Updates a company role in place. Only the fields present in the input change;
 * `resources: []` clears the grant, while omitting it leaves the grant alone.
 * Template roles (no company) are Admin-only and refused here.
 */
class UpdateCompanyRole implements ResolverInterface
{
    public function __construct(
        private readonly RoleGraphQlAuthorizer $authorizer,
        private readonly CompanyRoleRepositoryInterface $roleRepository,
        private readonly ResourceValidator $resourceValidator,
        private readonly CompanyRoleFormatter $formatter,
        private readonly BaseRolePermissions $baseRolePermissions
    ) {
    }

    /**
     * @param mixed $context
     * @param array<string, mixed>|null $args
     * @return array<string, mixed>
     */
    public function resolve(Field $field, $context, ResolveInfo $info, ?array $value = null, ?array $args = null)
    {
        $customerId = $this->authorizer->requireCustomerId($context);

        $input = $args['input'] ?? [];
        $roleId = (int) ($input['id'] ?? 0);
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

        if (array_key_exists('code', $input)) {
            $code = trim((string) $input['code']);
            if ($code === '') {
                throw new GraphQlInputException(__('code cannot be empty.'));
            }

            if ($this->baseRolePermissions->appliesTo($code)) {
                throw new GraphQlInputException(
                    __('The code "%1" is reserved for a built-in role and cannot be used for a custom role.', $code)
                );
            }

            $existing = $this->roleRepository->getByCode($companyId, $code);
            if ($existing !== null && (int) $existing->getRoleId() !== $roleId) {
                throw new GraphQlInputException(
                    __('A role with code "%1" already exists for this company.', $code)
                );
            }

            $role->setCode($code);
        }

        if (array_key_exists('name', $input)) {
            $name = trim((string) $input['name']);
            if ($name === '') {
                throw new GraphQlInputException(__('name cannot be empty.'));
            }

            $role->setName($name);
        }

        if (array_key_exists('resources', $input)) {
            $role->setResources($this->resourceValidator->validate($input['resources'] ?? []));
        }

        return $this->formatter->format($this->roleRepository->save($role));
    }
}
