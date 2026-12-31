<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Model;

use MageOS\B2BCompany\Api\CompanyManagementInterface;
use MageOS\B2BCompany\Api\CompanyRepositoryInterface;
use MageOS\B2BCompany\Api\Data\CompanyInterface;

/**
 * Closes companies instead of deleting them, so their orders and history survive.
 */
class CompanyManagement implements CompanyManagementInterface
{
    public function __construct(
        private readonly CompanyRepositoryInterface $companyRepository
    ) {
    }

    /**
     * @inheritDoc
     */
    public function close(int $companyId): CompanyInterface
    {
        $company = $this->companyRepository->get($companyId);

        if ($company->getStatus() !== CompanyStatus::CLOSED) {
            $company->setStatus(CompanyStatus::CLOSED);
            $this->companyRepository->save($company);
        }

        return $company;
    }
}
