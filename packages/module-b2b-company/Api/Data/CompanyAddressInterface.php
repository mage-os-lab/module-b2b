<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Api\Data;

/**
 * B2B Company Address — owned by the company, not a customer,
 * so a site address stays when an employee leaves.
 *
 * Extensible so added fields (e.g. Lau's "site equipment") can be declared
 * natively; customer-API visibility is governed by FieldVisibilityInterface.
 *
 * @api
 */
interface CompanyAddressInterface extends \Magento\Framework\Api\ExtensibleDataInterface
{
    public const ADDRESS_ID = 'address_id';
    public const COMPANY_ID = 'company_id';
    public const TYPE = 'type';
    public const STREET = 'street';
    public const CITY = 'city';
    public const REGION = 'region';
    public const POSTCODE = 'postcode';
    public const COUNTRY_ID = 'country_id';
    public const TELEPHONE = 'telephone';

    public const TYPE_LEGAL = 'legal';
    public const TYPE_BILLING = 'billing';
    public const TYPE_SHIPPING = 'shipping';

    public function getAddressId(): ?int;

    public function setAddressId(?int $addressId): self;

    public function getCompanyId(): int;

    public function setCompanyId(int $companyId): self;

    public function getType(): string;

    public function setType(string $type): self;

    public function getStreet(): ?string;

    public function setStreet(?string $street): self;

    public function getCity(): ?string;

    public function setCity(?string $city): self;

    public function getRegion(): ?string;

    public function setRegion(?string $region): self;

    public function getPostcode(): ?string;

    public function setPostcode(?string $postcode): self;

    public function getCountryId(): ?string;

    public function setCountryId(?string $countryId): self;

    public function getTelephone(): ?string;

    public function setTelephone(?string $telephone): self;

    /**
     * @return \MageOS\B2BCompany\Api\Data\CompanyAddressExtensionInterface|null
     */
    public function getExtensionAttributes(): ?CompanyAddressExtensionInterface;

    /**
     * @param \MageOS\B2BCompany\Api\Data\CompanyAddressExtensionInterface $extensionAttributes
     * @return $this
     */
    public function setExtensionAttributes(CompanyAddressExtensionInterface $extensionAttributes): self;
}
