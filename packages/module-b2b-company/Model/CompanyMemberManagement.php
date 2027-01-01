<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Model;

use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Stdlib\DateTime\DateTime;
use MageOS\B2BCompany\Api\CompanyMemberManagementInterface;
use MageOS\B2BCompany\Api\CompanyMemberRepositoryInterface;
use MageOS\B2BCompany\Api\Data\CompanyMemberInterface;
use MageOS\B2BCompany\Api\Data\CompanyMemberInterfaceFactory;
use MageOS\B2BCompany\Model\Invite\InviteTokenManager;

class CompanyMemberManagement implements CompanyMemberManagementInterface
{
    /**
     * @param int $inviteLifetimeDays How long an invite link stays acceptable,
     *        in days; 0 disables expiry. Wired in di.xml.
     */
    public function __construct(
        private readonly CompanyMemberInterfaceFactory $memberFactory,
        private readonly CompanyMemberRepositoryInterface $memberRepository,
        private readonly InviteTokenManager $tokenManager,
        private readonly DateTime $date,
        private readonly CustomerRepositoryInterface $customerRepository,
        private readonly SearchCriteriaBuilder $searchCriteriaBuilder,
        private readonly int $inviteLifetimeDays = 7
    ) {
    }

    public function invite(
        int $companyId,
        string $email,
        string $roleCode = CompanyMemberInterface::ROLE_BUYER
    ): CompanyMemberInterface {
        // Re-inviting an address reuses its membership row instead of stacking a
        // second one. Someone already active cannot be re-invited; anyone else
        // (a pending or a disabled member) is re-issued on the same row.
        $member = $this->findMembership($companyId, $email);
        if ($member !== null && $member->getStatus() === MemberStatus::ACTIVE) {
            throw new LocalizedException(
                __('%1 is already an active member of this company.', $email)
            );
        }
        if ($member === null) {
            $member = $this->memberFactory->create();
            $member->setCompanyId($companyId)->setInviteEmail($email);
        }

        // Re-stamp invited_at on every (re-)issue: the token is signed over it, so
        // this rotates the link — invalidating any older one — and restarts the
        // expiry clock.
        $member->setRoleCode($roleCode)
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

        // Age the link out. Checked from member data only (no customer loaded yet),
        // so an expired link never reveals the invited address.
        if ($this->isExpired($member)) {
            throw new LocalizedException(
                __('This invitation has expired. Please ask a company administrator to send a new one.')
            );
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

    /**
     * The company's membership for an email address, or null if there is none.
     * The invite_email column keeps its value after acceptance, so this also
     * finds a member who has already joined. Matching is case-insensitive by the
     * column's collation.
     */
    private function findMembership(int $companyId, string $email): ?CompanyMemberInterface
    {
        $criteria = $this->searchCriteriaBuilder
            ->addFilter(CompanyMemberInterface::COMPANY_ID, $companyId)
            ->addFilter(CompanyMemberInterface::INVITE_EMAIL, $email)
            ->create();

        $items = $this->memberRepository->getList($criteria)->getItems();

        return $items === [] ? null : reset($items);
    }

    private function isExpired(CompanyMemberInterface $member): bool
    {
        if ($this->inviteLifetimeDays <= 0) {
            return false;
        }

        $invitedAt = (string) $member->getInvitedAt();
        $issuedAt = $invitedAt === '' ? false : strtotime($invitedAt . ' UTC');
        if ($issuedAt === false) {
            // No decodable issue time: treat the link as expired (fail closed).
            return true;
        }

        return ($this->date->gmtTimestamp() - $issuedAt) > $this->inviteLifetimeDays * 86400;
    }
}
