<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Controller\Adminhtml\Member;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultInterface;
use MageOS\B2BCompany\Api\CompanyMemberManagementInterface;
use MageOS\B2BCompany\Api\Data\CompanyMemberInterface;
use MageOS\B2BCompany\Model\Invite\InviteNotifier;

class InviteSave extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'MageOS_B2BCompany::members';

    public function __construct(
        Context $context,
        private readonly CompanyMemberManagementInterface $memberManagement,
        private readonly InviteNotifier $inviteNotifier
    ) {
        parent::__construct($context);
    }

    public function execute(): ResultInterface
    {
        /** @var \Magento\Backend\Model\View\Result\Redirect $resultRedirect */
        $resultRedirect = $this->resultRedirectFactory->create();
        $data = $this->getRequest()->getPostValue();

        $companyId = isset($data['company_id']) ? (int) $data['company_id'] : 0;
        $email = isset($data['invite_email']) ? trim((string) $data['invite_email']) : '';
        $role = !empty($data['role_code']) ? (string) $data['role_code'] : CompanyMemberInterface::ROLE_BUYER;

        if (!$companyId || $email === '' || !\filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->messageManager->addErrorMessage(__('Please choose a company and enter a valid email address.'));

            return $resultRedirect->setPath('*/*/invite');
        }

        try {
            $member = $this->memberManagement->invite($companyId, $email, $role);
            $token = $this->memberManagement->generateInviteToken($member);
            $this->inviteNotifier->send($member, $token);

            $this->messageManager->addSuccessMessage(
                __('Invitation sent to %1. The membership is pending acceptance.', $email)
            );

            return $resultRedirect->setPath('*/*/');
        } catch (\Exception $e) {
            $this->messageManager->addErrorMessage(__('Could not send the invitation: %1', $e->getMessage()));

            return $resultRedirect->setPath('*/*/invite');
        }
    }
}
