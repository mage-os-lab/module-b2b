<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompanyRolesGraphQl\Model\Resolver;

use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use MageOS\B2BCompany\Model\BaseRolePermissions;
use MageOS\B2BCompanyRoles\Api\CompanyRoleRepositoryInterface;
use MageOS\B2BCompanyRoles\Api\Data\CompanyRoleInterfaceFactory;
use MageOS\B2BCompanyRolesGraphQl\Model\CompanyRoleFormatter;
use MageOS\B2BCompanyRolesGraphQl\Model\ResourceValidator;
use MageOS\B2BCompanyRolesGraphQl\Model\RoleGraphQlAuthorizer;

/**
 * Creates a company-scoped role. Gated by manage_roles on the target company;
 * the code must be unique within it, and every granted token must be declared.
 */
class CreateCompanyRole implements ResolverInterface
{
    public function __construct(
        private readonly RoleGraphQlAuthorizer $authorizer,
        private readonly CompanyRoleRepositoryInterface $roleRepository,
        private readonly CompanyRoleInterfaceFactory $roleFactory,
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
        $companyId = (int) ($input['company_id'] ?? 0);
        $code = trim((string) ($input['code'] ?? ''));
        $name = trim((string) ($input['name'] ?? ''));

        if ($companyId === 0 || $code === '' || $name === '') {
            throw new GraphQlInputException(__('company_id, code and name are required.'));
        }

        if ($this->baseRolePermissions->appliesTo($code)) {
            throw new GraphQlInputException(
                __('The code "%1" is reserved for a built-in role and cannot be used for a custom role.', $code)
            );
        }

        $this->authorizer->assertCanManage($customerId, $companyId);

        $resources = $this->resourceValidator->validate($input['resources'] ?? []);

        if ($this->roleRepository->getByCode($companyId, $code) !== null) {
            throw new GraphQlInputException(
                __('A role with code "%1" already exists for this company.', $code)
            );
        }

        $role = $this->roleFactory->create();
        $role->setCompanyId($companyId)
            ->setCode($code)
            ->setName($name)
            ->setResources($resources);

        return $this->formatter->format($this->roleRepository->save($role));
    }
}
