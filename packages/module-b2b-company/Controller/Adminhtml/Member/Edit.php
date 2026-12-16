<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Controller\Adminhtml\Member;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\View\Result\PageFactory;
use MageOS\B2BCompany\Api\CompanyMemberRepositoryInterface;

class Edit extends Action
{
    public const ADMIN_RESOURCE = 'MageOS_B2BCompany::members';

    public function __construct(
        Context $context,
        private readonly PageFactory $resultPageFactory,
        private readonly CompanyMemberRepositoryInterface $memberRepository
    ) {
        parent::__construct($context);
    }

    public function execute(): ResultInterface
    {
        $memberId = (int) $this->getRequest()->getParam('member_id');

        if ($memberId) {
            try {
                $this->memberRepository->get($memberId);
            } catch (NoSuchEntityException $e) {
                $this->messageManager->addErrorMessage(__('This member no longer exists.'));
                /** @var \Magento\Backend\Model\View\Result\Redirect $resultRedirect */
                $resultRedirect = $this->resultRedirectFactory->create();

                return $resultRedirect->setPath('*/*/');
            }
        }

        $resultPage = $this->resultPageFactory->create();
        $resultPage->setActiveMenu('MageOS_B2BCompany::members');
        $resultPage->getConfig()->getTitle()->prepend($memberId ? __('Edit Member') : __('New Member'));

        return $resultPage;
    }
}
