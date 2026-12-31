<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompanyGraphQl\Model\Resolver;

use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlAuthorizationException;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use MageOS\B2BCompany\Api\CompanyRepositoryInterface;
use MageOS\B2BCompany\Api\CompanyMemberRepositoryInterface;
use MageOS\B2BCompany\Api\Data\CompanyMemberInterface;
use MageOS\B2BCompany\Api\FieldVisibilityInterface;
use MageOS\B2BCompany\Api\MemberPermissionResolverInterface;
use MageOS\B2BCompany\Model\MemberStatus;
use MageOS\B2BCompanyGraphQl\Model\CompanyValueFormatter;
use MageOS\B2BCompanyGraphQl\Model\CustomAttributeWriter;

/**
 * Customer mutation to write a custom attribute. Three gates, in order:
 *   1. Authenticated customer (guests rejected).
 *   2. Ownership — the customer is an active member of the target company.
 *   3. Write tier — FieldVisibility::isWritable(..., AUDIENCE_CUSTOMER); this is
 *      where an admin-only field (internal_rating) or a read-only field is
 *      refused, so customer_write is the only tier a customer token can set.
 * The capability/`permission` check (via getRequiredPermission) belongs here too
 * and lands with CompanyRoles; for v1 the declared fields require none.
 */
class SetCompanyCustomAttribute implements ResolverInterface
{
    /**
     * Writable attribute code → the extension-attribute setter.
     *
     * @var array<string, string>
     */
    private const WRITERS = [
        'po_reference' => 'setPoReference',
        'internal_rating' => 'setInternalRating',
    ];

    public function __construct(
        private readonly CompanyRepositoryInterface $companyRepository,
        private readonly CompanyMemberRepositoryInterface $memberRepository,
        private readonly SearchCriteriaBuilder $searchCriteriaBuilder,
        private readonly FieldVisibilityInterface $fieldVisibility,
        private readonly MemberPermissionResolverInterface $memberPermissions,
        private readonly CustomAttributeWriter $attributeWriter,
        private readonly CompanyValueFormatter $formatter
    ) {
    }

    /**
     * @param mixed $context
     * @param array<string, mixed>|null $args
     * @return array<string, mixed>
     */
    public function resolve(Field $field, $context, ResolveInfo $info, ?array $value = null, ?array $args = null)
    {
        $customerId = $this->requireCustomer($context);

        $input = $args['input'] ?? [];
        $companyId = (int) ($input['company_id'] ?? 0);
        $code = (string) ($input['code'] ?? '');
        $newValue = (string) ($input['value'] ?? '');

        if ($companyId === 0 || $code === '') {
            throw new GraphQlInputException(__('company_id and code are required.'));
        }
        if (!isset(self::WRITERS[$code])) {
            throw new GraphQlInputException(__('Unknown company attribute "%1".', $code));
        }

        if (!$this->isActiveMember($customerId, $companyId)) {
            throw new GraphQlAuthorizationException(
                __('You are not a member of this company.')
            );
        }

        if (!$this->fieldVisibility->isWritable('company', $code, FieldVisibilityInterface::AUDIENCE_CUSTOMER)) {
            throw new GraphQlAuthorizationException(
                __('The field "%1" cannot be written by a customer.', $code)
            );
        }

        // Beyond the tier, a field may require a capability. Checked company-wide
        // (no unit scope); base roles always apply, custom codes need the roles module.
        $permission = $this->fieldVisibility->getRequiredPermission('company', $code);
        if ($permission !== null && !$this->memberPermissions->isAllowed($customerId, $companyId, null, $permission)) {
            throw new GraphQlAuthorizationException(
                __('You do not have the "%1" permission required to write "%2".', $permission, $code)
            );
        }

        $company = $this->companyRepository->get($companyId);

        // Surgical single-column write rather than re-saving the whole entity,
        // so a concurrent change to another column is not clobbered.
        $this->attributeWriter->write($companyId, $code, $newValue);

        // Reflect the new value onto the loaded entity so the response — and the
        // custom_attributes child resolver, which reads this model — is
        // consistent without a second load.
        $setter = self::WRITERS[$code];
        $extension = $company->getExtensionAttributes();
        $extension->{$setter}($newValue);
        $company->setExtensionAttributes($extension);

        return $this->formatter->format($company);
    }

    /**
     * @param mixed $context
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

    private function isActiveMember(int $customerId, int $companyId): bool
    {
        $criteria = $this->searchCriteriaBuilder
            ->addFilter(CompanyMemberInterface::CUSTOMER_ID, $customerId)
            ->addFilter(CompanyMemberInterface::COMPANY_ID, $companyId)
            ->addFilter(CompanyMemberInterface::STATUS, MemberStatus::ACTIVE)
            ->create();

        return $this->memberRepository->getList($criteria)->getTotalCount() > 0;
    }
}
