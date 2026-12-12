<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Api\Data;

/**
 * B2B Company entity.
 *
 * Extensible so merchants and third-party modules can add fields natively,
 * via their own extension_attributes.xml. The visibility of any added field
 * on the customer API is governed separately — see FieldVisibilityInterface
 * and docs/design/field-visibility-tiers.md (issue #8).
 *
 * @api
 */
interface CompanyInterface extends \Magento\Framework\Api\ExtensibleDataInterface
{
    public const ENTITY_ID = 'entity_id';
    public const NAME = 'name';
    public const STATUS = 'status';
    public const WEBSITE_ID = 'website_id';
    public const CUSTOMER_GROUP_ID = 'customer_group_id';
    public const MAIN_MEMBER_ID = 'main_member_id';
    public const PAYMENT_TERMS = 'payment_terms';
    public const EMAIL = 'email';
    public const CREATED_AT = 'created_at';
    public const UPDATED_AT = 'updated_at';

    public function getEntityId(): ?int;

    public function setEntityId(?int $entityId): self;

    public function getName(): ?string;

    public function setName(string $name): self;

    public function getStatus(): int;

    public function setStatus(int $status): self;

    public function getWebsiteId(): ?int;

    public function setWebsiteId(?int $websiteId): self;

    public function getCustomerGroupId(): ?int;

    public function setCustomerGroupId(?int $customerGroupId): self;

    public function getMainMemberId(): ?int;

    public function setMainMemberId(?int $mainMemberId): self;

    public function getPaymentTerms(): ?string;

    public function setPaymentTerms(?string $paymentTerms): self;

    public function getEmail(): ?string;

    public function setEmail(?string $email): self;

    public function getCreatedAt(): ?string;

    public function getUpdatedAt(): ?string;

    /**
     * @return \MageOS\B2BCompany\Api\Data\CompanyExtensionInterface|null
     */
    public function getExtensionAttributes(): ?CompanyExtensionInterface;

    /**
     * @param \MageOS\B2BCompany\Api\Data\CompanyExtensionInterface $extensionAttributes
     * @return $this
     */
    public function setExtensionAttributes(CompanyExtensionInterface $extensionAttributes): self;
}
