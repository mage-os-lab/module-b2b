<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Model;

use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Lock\LockManagerInterface;
use Magento\Framework\Math\Random;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Magento\Store\Model\StoreManagerInterface;
use MageOS\B2BCompany\Api\CompanyMemberManagementInterface;
use MageOS\B2BCompany\Api\CompanyMemberRepositoryInterface;
use MageOS\B2BCompany\Api\CompanyRepositoryInterface;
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
        private readonly CompanyRepositoryInterface $companyRepository,
        private readonly ResourceConnection $resourceConnection,
        private readonly StoreManagerInterface $storeManager,
        private readonly int $inviteLifetimeDays = 7
    ) {
    }

    public function invite(
        int $companyId,
        string $email,
        string $roleCode = CompanyMemberInterface::ROLE_BUYER
    ): CompanyMemberInterface {
        // invite() owns its atomicity: it serializes on a per-address lock and
        // relies on its write committing *before* the lock is released, so a
        // second caller sees the row. Inside a caller's open transaction the write
        // would not commit until the outer commit — after the lock is gone — so
        // two callers could each insert. Refuse rather than silently stack rows.
        if ($this->resourceConnection->getConnection()->getTransactionLevel() > 0) {
            throw new LocalizedException(
                __('A company member invitation cannot be issued inside a database transaction.')
            );
        }

        // The company's website scopes how the invited address is resolved to a
        // customer account (accounts may be website-scoped). A null id means the
        // company spans all websites, so the address is resolved on each of them.
        $websiteId = $this->companyRepository->get($companyId)->getWebsiteId();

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
            // a second one. If the address's customer account is already an active
            // member it cannot be re-invited; a disabled member or a still-pending
            // invite is re-issued on the same row.
            $member = $this->resolveReusableMember($companyId, $email, $websiteId);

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
     * Pick the row a (re-)invite should write to, refusing if the address already
     * belongs to an active member.
     *
     * "Active member" is decided by the *customer account* that currently owns the
     * address, never by a stored invite_email. That column is a snapshot taken at
     * invite time and is not refreshed when a member later changes their account
     * email, so matching an active row on it would both miss a member linked only
     * by customer id and wrongly block the new owner of a recycled address.
     *
     * @throws LocalizedException if the address's customer is already an active member.
     */
    private function resolveReusableMember(int $companyId, string $email, ?int $websiteId): CompanyMemberInterface
    {
        // The address can resolve to more than one customer account — a company
        // with no website id ("All Websites") reaches website-scoped accounts on
        // every website. Any active one blocks the invite; a disabled one is the
        // row to reuse. (company_id, customer_id) is unique, so each owner yields
        // at most one row.
        $ownMember = null;
        foreach ($this->customerIdsForEmail($email, $websiteId) as $customerId) {
            foreach ($this->membersMatching($companyId, CompanyMemberInterface::CUSTOMER_ID, (string) $customerId) as $member) {
                if ($member->getStatus() === MemberStatus::ACTIVE) {
                    throw new LocalizedException(
                        __('%1 is already an active member of this company.', $email)
                    );
                }
                // Re-inviting a disabled member: reuse their own row so acceptance
                // updates it in place instead of colliding on (company, customer).
                $ownMember = $member;
            }
        }
        if ($ownMember !== null) {
            return $ownMember->setInviteEmail($email);
        }

        // No customer-linked membership for the address's owner. Reuse a still-open
        // invite to this address — one that was never accepted, whether it is still
        // pending or was since disabled in Admin — so a resend updates it in place
        // rather than leaving a duplicate. Prefer a pending row over a disabled one.
        // An accepted row that merely keeps this address as a stale invite_email is
        // left alone (its owner may have since moved to another address).
        $reopen = null;
        foreach ($this->membersMatching($companyId, CompanyMemberInterface::INVITE_EMAIL, $email) as $member) {
            if ($member->getCustomerId() !== null) {
                continue;
            }
            if ($member->getStatus() === MemberStatus::INVITED) {
                return $member;
            }
            if ($member->getStatus() === MemberStatus::DISABLED) {
                $reopen = $member;
            }
        }
        if ($reopen !== null) {
            return $reopen;
        }

        $member = $this->memberFactory->create();
        return $member->setCompanyId($companyId)->setInviteEmail($email);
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
     * Ids of the customer accounts that own the address within the company's reach.
     *
     * A website-scoped company resolves the address on its own website. A company
     * with no website id ("All Websites") may match a website-scoped account on any
     * website, so every website is checked and the distinct ids returned — missing
     * one would let an active member there be invited again and then collide on
     * (company, customer) at acceptance. Empty when the address has no account, in
     * which case there can be no customer-linked membership to collide with.
     *
     * @return int[]
     */
    private function customerIdsForEmail(string $email, ?int $websiteId): array
    {
        if ($websiteId !== null) {
            $id = $this->customerIdOn($email, $websiteId);
            return $id === null ? [] : [$id];
        }

        $ids = [];
        foreach ($this->storeManager->getWebsites() as $website) {
            $id = $this->customerIdOn($email, (int) $website->getId());
            if ($id !== null) {
                $ids[$id] = $id;
            }
        }

        return array_values($ids);
    }

    /**
     * The id of the customer account that owns the address on one website, or null
     * if none is resolvable. Website scope matters when customer accounts are
     * per-website (`customer/account_share/scope`).
     */
    private function customerIdOn(string $email, int $websiteId): ?int
    {
        try {
            return (int) $this->customerRepository->get($email, $websiteId)->getId();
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
