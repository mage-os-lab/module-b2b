<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BSalesGraphQl\Model;

use Magento\Framework\Exception\NoSuchEntityException;
use MageOS\B2BCompany\Api\CompanyRepositoryInterface;
use MageOS\B2BCompany\Api\CompanyUnitRepositoryInterface;
use MageOS\B2BSales\Api\Data\BuyingContextInterface;

/**
 * Shapes a BuyingContext value object into the GraphQL BuyingContext type,
 * enriching the ids with company / unit names for display. Name lookups are
 * best-effort: a context can outlive the company or unit it points at (the
 * columns carry no foreign key, by design), so a missing entity yields a null
 * name rather than an error — the ids still describe what the cart carries.
 */
class BuyingContextFormatter
{
    public function __construct(
        private readonly CompanyRepositoryInterface $companyRepository,
        private readonly CompanyUnitRepositoryInterface $unitRepository
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function format(BuyingContextInterface $context): array
    {
        return [
            'is_personal' => $context->isPersonal(),
            'company_id' => $context->getCompanyId(),
            'company_name' => $this->companyName($context->getCompanyId()),
            'company_unit_id' => $context->getCompanyUnitId(),
            'company_unit_name' => $this->unitName($context->getCompanyUnitId()),
            'company_member_id' => $context->getCompanyMemberId(),
        ];
    }

    private function companyName(?int $companyId): ?string
    {
        if ($companyId === null) {
            return null;
        }
        try {
            return $this->companyRepository->get($companyId)->getName();
        } catch (NoSuchEntityException) {
            return null;
        }
    }

    private function unitName(?int $unitId): ?string
    {
        if ($unitId === null) {
            return null;
        }
        try {
            return $this->unitRepository->get($unitId)->getName();
        } catch (NoSuchEntityException) {
            return null;
        }
    }
}
