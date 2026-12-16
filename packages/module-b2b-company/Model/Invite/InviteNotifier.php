<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Model\Invite;

use Magento\Framework\App\Area;
use Magento\Framework\Mail\Template\TransportBuilder;
use Magento\Store\Model\StoreManagerInterface;
use MageOS\B2BCompany\Api\CompanyRepositoryInterface;
use MageOS\B2BCompany\Api\Data\CompanyMemberInterface;

/**
 * Sends the invite acceptance email carrying the HMAC-token link.
 */
class InviteNotifier
{
    public const TEMPLATE_ID = 'b2bcompany_invite_email_template';
    private const ACCEPT_PATH = 'b2bcompany/invite/accept';

    public function __construct(
        private readonly TransportBuilder $transportBuilder,
        private readonly StoreManagerInterface $storeManager,
        private readonly CompanyRepositoryInterface $companyRepository
    ) {
    }

    public function send(CompanyMemberInterface $member, string $token): void
    {
        $store = $this->storeManager->getStore();
        $company = $this->companyRepository->get($member->getCompanyId());

        $acceptUrl = $store->getBaseUrl() . self::ACCEPT_PATH . '?' . http_build_query([
            'member_id' => (int) $member->getMemberId(),
            'token' => $token,
        ]);

        $transport = $this->transportBuilder
            ->setTemplateIdentifier(self::TEMPLATE_ID)
            ->setTemplateOptions(['area' => Area::AREA_FRONTEND, 'store' => $store->getId()])
            ->setTemplateVars([
                'company_name' => (string) $company->getName(),
                'role' => $member->getRoleCode(),
                'accept_url' => $acceptUrl,
                'store_name' => $store->getFrontendName(),
            ])
            ->setFromByScope('general', $store->getId())
            ->addTo((string) $member->getInviteEmail())
            ->getTransport();

        $transport->sendMessage();
    }
}
