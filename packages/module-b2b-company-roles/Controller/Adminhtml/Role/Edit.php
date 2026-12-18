<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompanyRoles\Controller\Adminhtml\Role;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\View\Result\PageFactory;
use MageOS\B2BCompanyRoles\Api\CompanyRoleRepositoryInterface;

class Edit extends Action
{
    public const ADMIN_RESOURCE = 'MageOS_B2BCompanyRoles::roles';

    public function __construct(
        Context $context,
        private readonly PageFactory $resultPageFactory,
        private readonly CompanyRoleRepositoryInterface $roleRepository
    ) {
        parent::__construct($context);
    }

    public function execute(): ResultInterface
    {
        $roleId = (int) $this->getRequest()->getParam('role_id');

        if ($roleId) {
            try {
                $this->roleRepository->get($roleId);
            } catch (NoSuchEntityException $e) {
                $this->messageManager->addErrorMessage(__('This role no longer exists.'));
                /** @var \Magento\Backend\Model\View\Result\Redirect $resultRedirect */
                $resultRedirect = $this->resultRedirectFactory->create();

                return $resultRedirect->setPath('*/*/');
            }
        }

        $resultPage = $this->resultPageFactory->create();
        $resultPage->setActiveMenu('MageOS_B2BCompanyRoles::roles');
        $resultPage->getConfig()->getTitle()->prepend($roleId ? __('Edit Role') : __('New Role'));

        return $resultPage;
    }
}
