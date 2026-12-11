<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Controller\Invite;

use Magento\Customer\Model\Session as CustomerSession;
use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\ResultInterface;
use MageOS\B2BCompany\Api\CompanyMemberManagementInterface;

/**
 * Storefront landing for an invite link: ?member_id=..&token=..
 * Requires the invited person to be signed in; then binds their customer to the
 * membership once the HMAC token verifies.
 */
class Accept extends Action implements HttpGetActionInterface
{
    public function __construct(
        Context $context,
        private readonly CustomerSession $customerSession,
        private readonly CompanyMemberManagementInterface $memberManagement
    ) {
        parent::__construct($context);
    }

    public function execute(): ResultInterface
    {
        /** @var \Magento\Framework\Controller\Result\Redirect $redirect */
        $redirect = $this->resultRedirectFactory->create();

        $memberId = (int) $this->getRequest()->getParam('member_id');
        $token = (string) $this->getRequest()->getParam('token');

        if (!$memberId || $token === '') {
            $this->messageManager->addErrorMessage(__('This invitation link is incomplete.'));

            return $redirect->setPath('customer/account');
        }

        if (!$this->customerSession->isLoggedIn()) {
            $this->customerSession->setBeforeAuthUrl($this->_url->getCurrentUrl());
            $this->messageManager->addNoticeMessage(__('Please sign in to accept your company invitation.'));

            return $redirect->setPath('customer/account/login');
        }

        try {
            $this->memberManagement->acceptInvite($memberId, $token, (int) $this->customerSession->getCustomerId());
            $this->messageManager->addSuccessMessage(__('Your company membership is now active.'));
        } catch (\Exception $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        }

        return $redirect->setPath('customer/account');
    }
}
