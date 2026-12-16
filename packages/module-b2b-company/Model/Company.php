<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Model;

use Magento\Framework\Model\AbstractExtensibleModel;
use MageOS\B2BCompany\Api\Data\CompanyExtensionInterface;
use MageOS\B2BCompany\Api\Data\CompanyInterface;
use MageOS\B2BCompany\Model\ResourceModel\Company as CompanyResource;

class Company extends AbstractExtensibleModel implements CompanyInterface
{
    protected function _construct(): void
    {
        $this->_init(CompanyResource::class);
    }

    public function getEntityId(): ?int
    {
        $value = $this->getData(self::ENTITY_ID);
        return $value === null ? null : (int) $value;
    }

    public function setEntityId($entityId): self
    {
        return $this->setData(self::ENTITY_ID, $entityId === null ? null : (int) $entityId);
    }

    public function getName(): ?string
    {
        $value = $this->getData(self::NAME);
        return $value === null ? null : (string) $value;
    }

    public function setName(string $name): CompanyInterface
    {
        return $this->setData(self::NAME, $name);
    }

    public function getStatus(): int
    {
        return (int) $this->getData(self::STATUS);
    }

    public function setStatus(int $status): CompanyInterface
    {
        return $this->setData(self::STATUS, $status);
    }

    public function getWebsiteId(): ?int
    {
        $value = $this->getData(self::WEBSITE_ID);
        return $value === null ? null : (int) $value;
    }

    public function setWebsiteId(?int $websiteId): CompanyInterface
    {
        return $this->setData(self::WEBSITE_ID, $websiteId);
    }

    public function getCustomerGroupId(): ?int
    {
        $value = $this->getData(self::CUSTOMER_GROUP_ID);
        return $value === null ? null : (int) $value;
    }

    public function setCustomerGroupId(?int $customerGroupId): CompanyInterface
    {
        return $this->setData(self::CUSTOMER_GROUP_ID, $customerGroupId);
    }

    public function getMainMemberId(): ?int
    {
        $value = $this->getData(self::MAIN_MEMBER_ID);
        return $value === null ? null : (int) $value;
    }

    public function setMainMemberId(?int $mainMemberId): CompanyInterface
    {
        return $this->setData(self::MAIN_MEMBER_ID, $mainMemberId);
    }

    public function getPaymentTerms(): ?string
    {
        $value = $this->getData(self::PAYMENT_TERMS);
        return $value === null ? null : (string) $value;
    }

    public function setPaymentTerms(?string $paymentTerms): CompanyInterface
    {
        return $this->setData(self::PAYMENT_TERMS, $paymentTerms);
    }

    public function getEmail(): ?string
    {
        $value = $this->getData(self::EMAIL);
        return $value === null ? null : (string) $value;
    }

    public function setEmail(?string $email): CompanyInterface
    {
        return $this->setData(self::EMAIL, $email);
    }

    public function getCreatedAt(): ?string
    {
        $value = $this->getData(self::CREATED_AT);
        return $value === null ? null : (string) $value;
    }

    public function getUpdatedAt(): ?string
    {
        $value = $this->getData(self::UPDATED_AT);
        return $value === null ? null : (string) $value;
    }

    public function getExtensionAttributes(): ?CompanyExtensionInterface
    {
        return $this->_getExtensionAttributes();
    }

    public function setExtensionAttributes(CompanyExtensionInterface $extensionAttributes): CompanyInterface
    {
        return $this->_setExtensionAttributes($extensionAttributes);
    }
}
