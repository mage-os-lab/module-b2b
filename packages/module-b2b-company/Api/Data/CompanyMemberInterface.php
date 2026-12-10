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
 * @api
 */
interface CompanyMemberInterface
{
    public const MEMBER_ID = 'member_id';
    public const COMPANY_ID = 'company_id';
    public const CUSTOMER_ID = 'customer_id';
    public const INVITE_EMAIL = 'invite_email';
    public const INVITED_AT = 'invited_at';
    public const ROLE_CODE = 'role_code';
    public const STATUS = 'status';
    public const JOB_TITLE = 'job_title';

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
}
