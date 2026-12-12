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
     * Create an INVITED membership for an email address not yet tied to a customer.
     *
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
     * Bind a customer to an invited membership once the token checks out.
     *
     * @throws NoSuchEntityException
     * @throws LocalizedException
     * @throws CouldNotSaveException
     */
    public function acceptInvite(int $memberId, string $token, int $customerId): CompanyMemberInterface;
}
