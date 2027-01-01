<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Model;

use Magento\Framework\Model\AbstractExtensibleModel;
use MageOS\B2BCompany\Api\Data\CompanyMemberExtensionInterface;
use MageOS\B2BCompany\Api\Data\CompanyMemberInterface;
use MageOS\B2BCompany\Model\ResourceModel\CompanyMember as CompanyMemberResource;

class CompanyMember extends AbstractExtensibleModel implements CompanyMemberInterface
{
    protected function _construct(): void
    {
        $this->_init(CompanyMemberResource::class);
    }

    public function getMemberId(): ?int
    {
        $value = $this->getData(self::MEMBER_ID);
        return $value === null ? null : (int) $value;
    }

    public function setMemberId(?int $memberId): CompanyMemberInterface
    {
        return $this->setData(self::MEMBER_ID, $memberId);
    }

    public function getCompanyId(): int
    {
        return (int) $this->getData(self::COMPANY_ID);
    }

    public function setCompanyId(int $companyId): CompanyMemberInterface
    {
        return $this->setData(self::COMPANY_ID, $companyId);
    }

    public function getCustomerId(): ?int
    {
        $value = $this->getData(self::CUSTOMER_ID);
        return $value === null ? null : (int) $value;
    }

    public function setCustomerId(?int $customerId): CompanyMemberInterface
    {
        return $this->setData(self::CUSTOMER_ID, $customerId);
    }

    public function getInviteEmail(): ?string
    {
        $value = $this->getData(self::INVITE_EMAIL);
        return $value === null ? null : (string) $value;
    }

    public function setInviteEmail(?string $inviteEmail): CompanyMemberInterface
    {
        return $this->setData(self::INVITE_EMAIL, $inviteEmail);
    }

    public function getInvitedAt(): ?string
    {
        $value = $this->getData(self::INVITED_AT);
        return $value === null ? null : (string) $value;
    }

    public function setInvitedAt(?string $invitedAt): CompanyMemberInterface
    {
        return $this->setData(self::INVITED_AT, $invitedAt);
    }

    public function getRoleCode(): string
    {
        return (string) $this->getData(self::ROLE_CODE);
    }

    public function setRoleCode(string $roleCode): CompanyMemberInterface
    {
        return $this->setData(self::ROLE_CODE, $roleCode);
    }

    public function getStatus(): int
    {
        return (int) $this->getData(self::STATUS);
    }

    public function setStatus(int $status): CompanyMemberInterface
    {
        return $this->setData(self::STATUS, $status);
    }

    public function getJobTitle(): ?string
    {
        $value = $this->getData(self::JOB_TITLE);
        return $value === null ? null : (string) $value;
    }

    public function setJobTitle(?string $jobTitle): CompanyMemberInterface
    {
        return $this->setData(self::JOB_TITLE, $jobTitle);
    }

    public function getInviteNonce(): ?string
    {
        $value = $this->getData(self::INVITE_NONCE);
        return $value === null ? null : (string) $value;
    }

    public function setInviteNonce(?string $inviteNonce): CompanyMemberInterface
    {
        return $this->setData(self::INVITE_NONCE, $inviteNonce);
    }

    public function getExtensionAttributes(): ?CompanyMemberExtensionInterface
    {
        return $this->_getExtensionAttributes();
    }

    public function setExtensionAttributes(CompanyMemberExtensionInterface $extensionAttributes): CompanyMemberInterface
    {
        return $this->_setExtensionAttributes($extensionAttributes);
    }
}
