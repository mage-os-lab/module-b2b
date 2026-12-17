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
use MageOS\B2BCompany\Api\CompanyMemberRepositoryInterface;
use MageOS\B2BCompany\Api\Data\CompanyMemberInterface;
use MageOS\B2BCompany\Api\FieldVisibilityInterface;
use MageOS\B2BCompany\Model\MemberStatus;

/**
 * Members of a company. Reachable only through a Company the entry resolver
 * already authorized for this customer, so no extra ownership check is needed
 * here. Per-role filtering of the list is a later concern (CompanyRoles / #10).
 */
class CompanyMembers implements ResolverInterface
{
    public function __construct(
        private readonly CompanyMemberRepositoryInterface $memberRepository,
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
            throw new GraphQlInputException(__('The company is not available to resolve its members.'));
        }

        $criteria = $this->searchCriteriaBuilder
            ->addFilter(CompanyMemberInterface::COMPANY_ID, (int) $value['model_id'])
            ->create();

        $members = [];
        foreach ($this->memberRepository->getList($criteria)->getItems() as $member) {
            /** @var CompanyMemberInterface $member */
            $attributes = $this->fieldVisibility->filterReadable(
                'company_member',
                [
                    'email' => $member->getInviteEmail(),
                    'role' => $member->getRoleCode(),
                    'status' => MemberStatus::toLabel($member->getStatus()),
                    'job_title' => $member->getJobTitle(),
                ],
                FieldVisibilityInterface::AUDIENCE_CUSTOMER
            );
            $members[] = ['id' => (int) $member->getMemberId()] + $attributes;
        }

        return $members;
    }
}
