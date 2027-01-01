<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Api;

use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use MageOS\B2BCompany\Api\Data\CompanyMemberInterface;

/**
 * Company membership lifecycle: invite a buyer, then accept the invite.
 *
 * @api
 */
interface CompanyMemberManagementInterface
{
    /**
     * Invite an email address into the company as an INVITED membership.
     *
     * Idempotent per address: re-inviting reuses the existing membership row and
     * re-issues it (which rotates the acceptance link and restarts its expiry)
     * rather than creating a second row. An address that is already an active
     * member cannot be re-invited.
     *
     * @throws LocalizedException When the address is already an active member.
     * @throws CouldNotSaveException
     */
    public function invite(
        int $companyId,
        string $email,
        string $roleCode = CompanyMemberInterface::ROLE_BUYER
    ): CompanyMemberInterface;

    /**
     * Deterministic HMAC token for the invite acceptance link.
     */
    public function generateInviteToken(CompanyMemberInterface $member): string;

    /**
     * Bind a customer to an invited membership once the token checks out, the
     * link has not expired, and the customer owns the invited address.
     *
     * @throws NoSuchEntityException
     * @throws LocalizedException When the token is invalid, the link has expired,
     *         or the customer's email does not match the invited address.
     * @throws CouldNotSaveException
     */
    public function acceptInvite(int $memberId, string $token, int $customerId): CompanyMemberInterface;
}
