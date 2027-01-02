<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Model;

use Magento\Framework\Model\AbstractExtensibleModel;
use MageOS\B2BCompany\Api\Data\CompanyUnitExtensionInterface;
use MageOS\B2BCompany\Api\Data\CompanyUnitInterface;
use MageOS\B2BCompany\Model\ResourceModel\CompanyUnit as CompanyUnitResource;

class CompanyUnit extends AbstractExtensibleModel implements CompanyUnitInterface
{
    protected function _construct(): void
    {
        $this->_init(CompanyUnitResource::class);
    }

    public function getUnitId(): ?int
    {
        $value = $this->getData(self::UNIT_ID);
        return $value === null ? null : (int) $value;
    }

    public function setUnitId(?int $unitId): CompanyUnitInterface
    {
        return $this->setData(self::UNIT_ID, $unitId);
    }

    public function getCompanyId(): int
    {
        return (int) $this->getData(self::COMPANY_ID);
    }

    public function setCompanyId(int $companyId): CompanyUnitInterface
    {
        return $this->setData(self::COMPANY_ID, $companyId);
    }

    public function getName(): string
    {
        return (string) $this->getData(self::NAME);
    }

    public function setName(string $name): CompanyUnitInterface
    {
        return $this->setData(self::NAME, $name);
    }

    public function isDefault(): bool
    {
        return (bool) $this->getData(self::IS_DEFAULT);
    }

    public function setIsDefault(bool $isDefault): CompanyUnitInterface
    {
        return $this->setData(self::IS_DEFAULT, $isDefault ? 1 : 0);
    }

    public function isActive(): bool
    {
        // Unset (a new unit before save) counts as active: the column defaults
        // to 1 and only an explicit deactivation writes 0.
        $value = $this->getData(self::IS_ACTIVE);
        return $value === null ? true : (bool) $value;
    }

    public function setIsActive(bool $isActive): CompanyUnitInterface
    {
        return $this->setData(self::IS_ACTIVE, $isActive ? 1 : 0);
    }

    public function getPaymentTerms(): ?string
    {
        $value = $this->getData(self::PAYMENT_TERMS);
        return $value === null ? null : (string) $value;
    }

    public function setPaymentTerms(?string $paymentTerms): CompanyUnitInterface
    {
        return $this->setData(self::PAYMENT_TERMS, $paymentTerms);
    }

    public function getCreatedAt(): ?string
    {
        $value = $this->getData(self::CREATED_AT);
        return $value === null ? null : (string) $value;
    }

    public function getExtensionAttributes(): ?CompanyUnitExtensionInterface
    {
        return $this->_getExtensionAttributes();
    }

    public function setExtensionAttributes(CompanyUnitExtensionInterface $extensionAttributes): CompanyUnitInterface
    {
        return $this->_setExtensionAttributes($extensionAttributes);
    }
}
