<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompanyRoles\Controller\Adminhtml\Role;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use MageOS\B2BCompanyRoles\Api\CompanyRoleRepositoryInterface;

class Delete extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'MageOS_B2BCompanyRoles::roles';

    public function __construct(
        Context $context,
        private readonly CompanyRoleRepositoryInterface $roleRepository
    ) {
        parent::__construct($context);
    }

    public function execute(): ResultInterface
    {
        /** @var \Magento\Backend\Model\View\Result\Redirect $resultRedirect */
        $resultRedirect = $this->resultRedirectFactory->create();
        $roleId = (int) $this->getRequest()->getParam('role_id');

        if (!$roleId) {
            $this->messageManager->addErrorMessage(__('We can\'t find a role to delete.'));

            return $resultRedirect->setPath('*/*/');
        }

        try {
            $this->roleRepository->deleteById($roleId);
            $this->messageManager->addSuccessMessage(__('The role has been deleted.'));
        } catch (NoSuchEntityException $e) {
            $this->messageManager->addErrorMessage(__('This role no longer exists.'));
        } catch (\Exception $e) {
            $this->messageManager->addErrorMessage($e->getMessage());

            return $resultRedirect->setPath('*/*/edit', ['role_id' => $roleId]);
        }

        return $resultRedirect->setPath('*/*/');
    }
}
