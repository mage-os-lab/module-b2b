<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Model;

use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Stdlib\DateTime\DateTime;
use MageOS\B2BCompany\Api\CompanyMemberManagementInterface;
use MageOS\B2BCompany\Api\CompanyMemberRepositoryInterface;
use MageOS\B2BCompany\Api\Data\CompanyMemberInterface;
use MageOS\B2BCompany\Api\Data\CompanyMemberInterfaceFactory;
use MageOS\B2BCompany\Model\Invite\InviteTokenManager;

class CompanyMemberManagement implements CompanyMemberManagementInterface
{
    public function __construct(
        private readonly CompanyMemberInterfaceFactory $memberFactory,
        private readonly CompanyMemberRepositoryInterface $memberRepository,
        private readonly InviteTokenManager $tokenManager,
        private readonly DateTime $date,
        private readonly CustomerRepositoryInterface $customerRepository
    ) {
    }

    public function invite(
        int $companyId,
        string $email,
        string $roleCode = CompanyMemberInterface::ROLE_BUYER
    ): CompanyMemberInterface {
        $member = $this->memberFactory->create();
        $member->setCompanyId($companyId)
            ->setInviteEmail($email)
            ->setRoleCode($roleCode)
            ->setStatus(MemberStatus::INVITED)
            ->setInvitedAt($this->date->gmtDate());

        return $this->memberRepository->save($member);
    }

    public function generateInviteToken(CompanyMemberInterface $member): string
    {
        return $this->tokenManager->generate($member);
    }

    public function acceptInvite(int $memberId, string $token, int $customerId): CompanyMemberInterface
    {
        $member = $this->memberRepository->get($memberId);

        if ($member->getStatus() !== MemberStatus::INVITED || !$this->tokenManager->verify($member, $token)) {
            throw new LocalizedException(__('This invitation is invalid or has already been used.'));
        }

        // Bind only the invited identity: the signed-in customer must own the
        // address the invite was issued to. The token proves the link is
        // authentic; this proves the right person is accepting it. The message
        // deliberately does not reveal the invited address.
        $customer = $this->customerRepository->getById($customerId);
        if (strtolower(trim($customer->getEmail())) !== strtolower(trim((string) $member->getInviteEmail()))) {
            throw new LocalizedException(
                __('This invitation was issued for a different email address. Please sign in with the invited address.')
            );
        }

        $member->setCustomerId($customerId)
            ->setStatus(MemberStatus::ACTIVE);

        return $this->memberRepository->save($member);
    }
}
