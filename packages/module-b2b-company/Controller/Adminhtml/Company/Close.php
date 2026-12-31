<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Controller\Adminhtml\Company;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use MageOS\B2BCompany\Api\CompanyManagementInterface;

class Close extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'MageOS_B2BCompany::company_manage';

    public function __construct(
        Context $context,
        private readonly CompanyManagementInterface $companyManagement
    ) {
        parent::__construct($context);
    }

    public function execute(): ResultInterface
    {
        /** @var \Magento\Backend\Model\View\Result\Redirect $resultRedirect */
        $resultRedirect = $this->resultRedirectFactory->create();
        $companyId = (int) $this->getRequest()->getParam('entity_id');

        if (!$companyId) {
            $this->messageManager->addErrorMessage(__('We can\'t find a company to close.'));

            return $resultRedirect->setPath('*/*/');
        }

        try {
            $this->companyManagement->close($companyId);
            $this->messageManager->addSuccessMessage(__('The company has been closed.'));
        } catch (NoSuchEntityException $e) {
            $this->messageManager->addErrorMessage(__('This company no longer exists.'));
        } catch (\Exception $e) {
            $this->messageManager->addErrorMessage($e->getMessage());

            return $resultRedirect->setPath('*/*/edit', ['entity_id' => $companyId]);
        }

        return $resultRedirect->setPath('*/*/');
    }
}
