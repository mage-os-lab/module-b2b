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
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Lock\LockManagerInterface;
use Magento\Framework\Math\Random;
use Magento\Framework\Stdlib\DateTime\DateTime;
use MageOS\B2BCompany\Api\CompanyMemberManagementInterface;
use MageOS\B2BCompany\Api\CompanyMemberRepositoryInterface;
use MageOS\B2BCompany\Api\Data\CompanyMemberInterface;
use MageOS\B2BCompany\Api\Data\CompanyMemberInterfaceFactory;
use MageOS\B2BCompany\Model\Invite\InviteTokenManager;

class CompanyMemberManagement implements CompanyMemberManagementInterface
{
    /** How long to wait for the per-address invite lock before giving up, seconds. */
    private const LOCK_TIMEOUT = 10;

    /** Hex length of the per-issue nonce (16 random bytes). */
    private const NONCE_LENGTH = 32;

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
        private readonly LockManagerInterface $lockManager,
        private readonly Random $random,
        private readonly int $inviteLifetimeDays = 7
    ) {
    }

    public function invite(
        int $companyId,
        string $email,
        string $roleCode = CompanyMemberInterface::ROLE_BUYER
    ): CompanyMemberInterface {
        // Serialize concurrent invites for the same address so the find-or-create
        // below can't race two callers into two rows (there is no unique key on
        // company_id + invite_email to fall back on).
        $lock = $this->inviteLockName($companyId, $email);
        if (!$this->lockManager->lock($lock, self::LOCK_TIMEOUT)) {
            throw new LocalizedException(
                __('Another invitation for %1 is already being processed. Please try again.', $email)
            );
        }

        try {
            // Re-inviting an address reuses its membership row instead of stacking
            // a second one. Someone already active — matched by the invited email
            // OR by the customer account that owns it — cannot be re-invited;
            // anyone else (pending or disabled) is re-issued on the same row.
            $member = $this->resolveReusableMember($companyId, $email);

            // A fresh nonce on every (re-)issue rotates the signed link — even a
            // resend within the same second, which invited_at (second resolution)
            // alone would not change. Re-stamping invited_at also restarts the
            // expiry clock and invalidates any older link.
            $member->setRoleCode($roleCode)
                ->setStatus(MemberStatus::INVITED)
                ->setInvitedAt($this->date->gmtDate())
                ->setInviteNonce($this->random->getRandomString(self::NONCE_LENGTH));

            return $this->memberRepository->save($member);
        } finally {
            $this->lockManager->unlock($lock);
        }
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
     * Pick the row a (re-)invite should write to, refusing if the address is
     * already active. Considers every membership that matches the address — by
     * invite_email and by the customer account that owns it — not just the first,
     * so a stale pending row can't hide an active one, and an active member
     * linked only by customer_id (no invite_email) is still caught.
     *
     * @throws LocalizedException if any match is an active member.
     */
    private function resolveReusableMember(int $companyId, string $email): CompanyMemberInterface
    {
        $reusable = null;
        foreach ($this->collectMemberships($companyId, $email) as $member) {
            if ($member->getStatus() === MemberStatus::ACTIVE) {
                throw new LocalizedException(
                    __('%1 is already an active member of this company.', $email)
                );
            }
            // Prefer a row already bound to the customer: accepting it updates that
            // one row, so it can't collide with the existing (company, customer)
            // membership the way a second, email-only row would.
            if ($reusable === null || $member->getCustomerId() !== null) {
                $reusable = $member;
            }
        }

        if ($reusable !== null) {
            return $reusable->setInviteEmail($email);
        }

        $member = $this->memberFactory->create();
        return $member->setCompanyId($companyId)->setInviteEmail($email);
    }

    /**
     * Every membership in the company that the address resolves to: rows whose
     * invite_email matches (kept after acceptance, case-insensitive by collation)
     * plus the row of the customer account that owns the address, if one exists.
     * De-duplicated by member id.
     *
     * @return CompanyMemberInterface[]
     */
    private function collectMemberships(int $companyId, string $email): array
    {
        $matches = [];
        foreach ($this->membersMatching($companyId, CompanyMemberInterface::INVITE_EMAIL, $email) as $member) {
            $matches[(int) $member->getMemberId()] = $member;
        }

        $customerId = $this->customerIdForEmail($email);
        if ($customerId !== null) {
            $byCustomer = $this->membersMatching(
                $companyId,
                CompanyMemberInterface::CUSTOMER_ID,
                (string) $customerId
            );
            foreach ($byCustomer as $member) {
                $matches[(int) $member->getMemberId()] = $member;
            }
        }

        return array_values($matches);
    }

    /**
     * @return CompanyMemberInterface[]
     */
    private function membersMatching(int $companyId, string $field, string $value): array
    {
        $criteria = $this->searchCriteriaBuilder
            ->addFilter(CompanyMemberInterface::COMPANY_ID, $companyId)
            ->addFilter($field, $value)
            ->create();

        return $this->memberRepository->getList($criteria)->getItems();
    }

    /**
     * The id of the customer account that owns the address, or null if there is
     * none resolvable — in which case there can be no customer-linked membership
     * to collide with.
     */
    private function customerIdForEmail(string $email): ?int
    {
        try {
            return (int) $this->customerRepository->get($email)->getId();
        } catch (NoSuchEntityException | LocalizedException) {
            return null;
        }
    }

    /**
     * Stable, length-bounded lock name for one company + address. The address is
     * hashed (case-folded) so it can't leak into lock storage; the hash is
     * truncated to keep the whole name well under the lock backend's 64-char
     * limit once its own prefix is added. A rare truncated-hash collision only
     * makes two different addresses serialize briefly — harmless.
     */
    private function inviteLockName(int $companyId, string $email): string
    {
        return 'b2b_invite_' . $companyId . '_' . substr(hash('sha256', strtolower(trim($email))), 0, 16);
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
