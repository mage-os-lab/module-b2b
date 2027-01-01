<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Model\Invite;

use Magento\Framework\App\DeploymentConfig;
use MageOS\B2BCompany\Api\Data\CompanyMemberInterface;

/**
 * Framework-wired facade over {@see InviteTokenSigner}.
 *
 * Keys the HMAC with the store's crypt key (env.php) and maps a membership to
 * the stable identity parts the signer hashes.
 */
class InviteTokenManager
{
    public function __construct(
        private readonly DeploymentConfig $deploymentConfig
    ) {
    }

    public function generate(CompanyMemberInterface $member): string
    {
        return $this->signer()->sign($this->parts($member));
    }

    public function verify(CompanyMemberInterface $member, string $token): bool
    {
        return $this->signer()->verify($this->parts($member), $token);
    }

    private function signer(): InviteTokenSigner
    {
        return new InviteTokenSigner($this->secretKey());
    }

    /**
     * @return array<int, int|string>
     */
    private function parts(CompanyMemberInterface $member): array
    {
        return [
            (int) $member->getMemberId(),
            $member->getCompanyId(),
            (string) $member->getInviteEmail(),
            (string) $member->getInvitedAt(),
            (string) $member->getInviteNonce(),
        ];
    }

    private function secretKey(): string
    {
        $key = (string) $this->deploymentConfig->get('crypt/key');
        // The crypt key may hold several newline-separated keys after a re-key;
        // sign with the most recent one.
        $keys = preg_split('/\R/', trim($key)) ?: [$key];

        return (string) end($keys);
    }
}
