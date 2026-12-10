<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Model\Invite;

/**
 * Stateless HMAC signer for company-member invite tokens.
 *
 * Deterministic: the token is derived from the membership identity and a secret
 * key, so nothing has to be stored in the row — the acceptance link carries
 * member_id + token and {@see verify()} recomputes and constant-time compares.
 *
 * Deliberately free of any Magento dependency so it is unit-testable in the
 * module's standalone PHPUnit bootstrap. The Magento-wired {@see InviteTokenManager}
 * supplies the secret key and adapts a CompanyMemberInterface to the parts here.
 */
final class InviteTokenSigner
{
    public function __construct(
        private readonly string $secret
    ) {
    }

    /**
     * @param array<int, int|string> $parts Stable identity of the membership.
     */
    public function sign(array $parts): string
    {
        return hash_hmac('sha256', implode('|', $parts), $this->secret);
    }

    /**
     * @param array<int, int|string> $parts
     */
    public function verify(array $parts, string $token): bool
    {
        return hash_equals($this->sign($parts), $token);
    }
}
