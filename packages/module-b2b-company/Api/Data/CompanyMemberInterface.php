<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Api\Data;

/**
 * B2B Company Member — a customer's membership in a company.
 * A customer can hold memberships in several companies.
 *
 * Extensible so added fields (e.g. a per-member capability) can be declared
 * natively; customer-API visibility is governed by FieldVisibilityInterface.
 *
 * @api
 */
interface CompanyMemberInterface extends \Magento\Framework\Api\ExtensibleDataInterface
{
    public const MEMBER_ID = 'member_id';
    public const COMPANY_ID = 'company_id';
    public const CUSTOMER_ID = 'customer_id';
    public const INVITE_EMAIL = 'invite_email';
    public const INVITED_AT = 'invited_at';
    public const ROLE_CODE = 'role_code';
    public const STATUS = 'status';
    public const JOB_TITLE = 'job_title';
    public const INVITE_NONCE = 'invite_nonce';

    public const ROLE_ADMIN = 'admin';
    public const ROLE_BUYER = 'buyer';

    public function getMemberId(): ?int;

    public function setMemberId(?int $memberId): self;

    public function getCompanyId(): int;

    public function setCompanyId(int $companyId): self;

    public function getCustomerId(): ?int;

    public function setCustomerId(?int $customerId): self;

    public function getInviteEmail(): ?string;

    public function setInviteEmail(?string $inviteEmail): self;

    public function getInvitedAt(): ?string;

    public function setInvitedAt(?string $invitedAt): self;

    public function getRoleCode(): string;

    public function setRoleCode(string $roleCode): self;

    public function getStatus(): int;

    public function setStatus(int $status): self;

    public function getJobTitle(): ?string;

    public function setJobTitle(?string $jobTitle): self;

    /**
     * Per-issue random that is folded into the invite token, so every reissue
     * rotates the acceptance link. Null for rows created before this field
     * existed.
     */
    public function getInviteNonce(): ?string;

    public function setInviteNonce(?string $inviteNonce): self;

    /**
     * @return \MageOS\B2BCompany\Api\Data\CompanyMemberExtensionInterface|null
     */
    public function getExtensionAttributes(): ?CompanyMemberExtensionInterface;

    /**
     * @param \MageOS\B2BCompany\Api\Data\CompanyMemberExtensionInterface $extensionAttributes
     * @return $this
     */
    public function setExtensionAttributes(CompanyMemberExtensionInterface $extensionAttributes): self;
}
