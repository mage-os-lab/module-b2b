<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Model;

use Magento\Framework\Model\AbstractExtensibleModel;
use MageOS\B2BCompany\Api\Data\CompanyAddressExtensionInterface;
use MageOS\B2BCompany\Api\Data\CompanyAddressInterface;
use MageOS\B2BCompany\Model\ResourceModel\CompanyAddress as CompanyAddressResource;

class CompanyAddress extends AbstractExtensibleModel implements CompanyAddressInterface
{
    protected function _construct(): void
    {
        $this->_init(CompanyAddressResource::class);
    }

    public function getAddressId(): ?int
    {
        $value = $this->getData(self::ADDRESS_ID);
        return $value === null ? null : (int) $value;
    }

    public function setAddressId(?int $addressId): CompanyAddressInterface
    {
        return $this->setData(self::ADDRESS_ID, $addressId);
    }

    public function getCompanyId(): int
    {
        return (int) $this->getData(self::COMPANY_ID);
    }

    public function setCompanyId(int $companyId): CompanyAddressInterface
    {
        return $this->setData(self::COMPANY_ID, $companyId);
    }

    public function getType(): string
    {
        return (string) $this->getData(self::TYPE);
    }

    public function setType(string $type): CompanyAddressInterface
    {
        return $this->setData(self::TYPE, $type);
    }

    public function getStreet(): ?string
    {
        $value = $this->getData(self::STREET);
        return $value === null ? null : (string) $value;
    }

    public function setStreet(?string $street): CompanyAddressInterface
    {
        return $this->setData(self::STREET, $street);
    }

    public function getCity(): ?string
    {
        $value = $this->getData(self::CITY);
        return $value === null ? null : (string) $value;
    }

    public function setCity(?string $city): CompanyAddressInterface
    {
        return $this->setData(self::CITY, $city);
    }

    public function getRegion(): ?string
    {
        $value = $this->getData(self::REGION);
        return $value === null ? null : (string) $value;
    }

    public function setRegion(?string $region): CompanyAddressInterface
    {
        return $this->setData(self::REGION, $region);
    }

    public function getPostcode(): ?string
    {
        $value = $this->getData(self::POSTCODE);
        return $value === null ? null : (string) $value;
    }

    public function setPostcode(?string $postcode): CompanyAddressInterface
    {
        return $this->setData(self::POSTCODE, $postcode);
    }

    public function getCountryId(): ?string
    {
        $value = $this->getData(self::COUNTRY_ID);
        return $value === null ? null : (string) $value;
    }

    public function setCountryId(?string $countryId): CompanyAddressInterface
    {
        return $this->setData(self::COUNTRY_ID, $countryId);
    }

    public function getTelephone(): ?string
    {
        $value = $this->getData(self::TELEPHONE);
        return $value === null ? null : (string) $value;
    }

    public function setTelephone(?string $telephone): CompanyAddressInterface
    {
        return $this->setData(self::TELEPHONE, $telephone);
    }

    public function getExtensionAttributes(): ?CompanyAddressExtensionInterface
    {
        return $this->_getExtensionAttributes();
    }

    public function setExtensionAttributes(CompanyAddressExtensionInterface $extensionAttributes): CompanyAddressInterface
    {
        return $this->_setExtensionAttributes($extensionAttributes);
    }
}
