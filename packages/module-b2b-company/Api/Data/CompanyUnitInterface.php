<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Api\Data;

/**
 * A company unit — the "where" a membership acts and an order is placed for.
 *
 * Every company owns at least one unit: an undeletable default, created with the
 * company, so single-site companies never think about units while orders,
 * addresses and (later) per-unit terms always attach to a unit on one code path
 * — the same shape MSI gives inventory with its default source. "Unit" rather
 * than "location" deliberately: a unit may be a physical site, but may equally
 * be a division or team, so the core attach-point carries no physical meaning.
 * The hierarchy (parent unit, type, per-unit roles) is a later CompanyStructure
 * concern; core owns only this flat default.
 *
 * Extensible so added fields can be declared natively; customer-API visibility
 * is governed by FieldVisibilityInterface.
 *
 * @api
 */
interface CompanyUnitInterface extends \Magento\Framework\Api\ExtensibleDataInterface
{
    public const UNIT_ID = 'unit_id';
    public const COMPANY_ID = 'company_id';
    public const NAME = 'name';
    public const IS_DEFAULT = 'is_default';
    public const IS_ACTIVE = 'is_active';
    public const PAYMENT_TERMS = 'payment_terms';
    public const CREATED_AT = 'created_at';

    public function getUnitId(): ?int;

    public function setUnitId(?int $unitId): self;

    public function getCompanyId(): int;

    public function setCompanyId(int $companyId): self;

    public function getName(): string;

    public function setName(string $name): self;

    /**
     * The company's single undeletable default unit, which owns anything not
     * assigned to a more specific unit.
     */
    public function isDefault(): bool;

    public function setIsDefault(bool $isDefault): self;

    /**
     * Whether the unit is active. Retiring a unit is a soft delete — is_active
     * becomes 0 so open orders and quotes still resolve it and it can be
     * restored — never a hard delete; an order keeps its own company snapshot
     * regardless (module-b2b-sales). The default unit stays active while its
     * company exists.
     */
    public function isActive(): bool;

    public function setIsActive(bool $isActive): self;

    /**
     * Payment terms code for this unit (e.g. net_30), or null to inherit the
     * company's. Applied on Purchase Order orders, most-specific-wins: a unit's
     * own terms override the company's.
     */
    public function getPaymentTerms(): ?string;

    public function setPaymentTerms(?string $paymentTerms): self;

    public function getCreatedAt(): ?string;

    /**
     * @return \MageOS\B2BCompany\Api\Data\CompanyUnitExtensionInterface|null
     */
    public function getExtensionAttributes(): ?CompanyUnitExtensionInterface;

    /**
     * @param \MageOS\B2BCompany\Api\Data\CompanyUnitExtensionInterface $extensionAttributes
     * @return $this
     */
    public function setExtensionAttributes(CompanyUnitExtensionInterface $extensionAttributes): self;
}
