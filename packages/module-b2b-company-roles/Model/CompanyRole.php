<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompanyRoles\Model;

use Magento\Framework\Model\AbstractModel;
use MageOS\B2BCompanyRoles\Api\Data\CompanyRoleInterface;
use MageOS\B2BCompanyRoles\Model\ResourceModel\CompanyRole as CompanyRoleResource;

class CompanyRole extends AbstractModel implements CompanyRoleInterface
{
    protected function _construct(): void
    {
        $this->_init(CompanyRoleResource::class);
    }

    public function getRoleId(): ?int
    {
        $value = $this->getData(self::ROLE_ID);
        return $value === null ? null : (int) $value;
    }

    public function setRoleId(?int $roleId): CompanyRoleInterface
    {
        return $this->setData(self::ROLE_ID, $roleId);
    }

    public function getCompanyId(): ?int
    {
        $value = $this->getData(self::COMPANY_ID);
        return $value === null ? null : (int) $value;
    }

    public function setCompanyId(?int $companyId): CompanyRoleInterface
    {
        return $this->setData(self::COMPANY_ID, $companyId);
    }

    public function getCode(): string
    {
        return (string) $this->getData(self::CODE);
    }

    public function setCode(string $code): CompanyRoleInterface
    {
        return $this->setData(self::CODE, $code);
    }

    public function getName(): string
    {
        return (string) $this->getData(self::NAME);
    }

    public function setName(string $name): CompanyRoleInterface
    {
        return $this->setData(self::NAME, $name);
    }

    /**
     * @return string[]
     */
    public function getResources(): array
    {
        return $this->getData('resources') ?? [];
    }

    /**
     * @param string[] $resources
     */
    public function setResources(array $resources): CompanyRoleInterface
    {
        return $this->setData('resources', array_values($resources));
    }
}
