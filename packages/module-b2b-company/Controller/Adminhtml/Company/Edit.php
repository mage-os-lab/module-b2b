<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Controller\Adminhtml\Company;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\View\Result\PageFactory;
use MageOS\B2BCompany\Api\CompanyRepositoryInterface;

class Edit extends Action
{
    public const ADMIN_RESOURCE = 'MageOS_B2BCompany::company_manage';

    public function __construct(
        Context $context,
        private readonly PageFactory $resultPageFactory,
        private readonly CompanyRepositoryInterface $companyRepository
    ) {
        parent::__construct($context);
    }

    public function execute(): ResultInterface
    {
        $companyId = (int) $this->getRequest()->getParam('entity_id');

        if ($companyId) {
            try {
                $this->companyRepository->get($companyId);
            } catch (\Magento\Framework\Exception\NoSuchEntityException $e) {
                $this->messageManager->addErrorMessage(__('This company no longer exists.'));
                /** @var \Magento\Backend\Model\View\Result\Redirect $resultRedirect */
                $resultRedirect = $this->resultRedirectFactory->create();

                return $resultRedirect->setPath('*/*/');
            }
        }

        $resultPage = $this->resultPageFactory->create();
        $resultPage->setActiveMenu('MageOS_B2BCompany::company');
        $resultPage->getConfig()->getTitle()->prepend(
            $companyId ? __('Edit Company') : __('New Company')
        );

        return $resultPage;
    }
}
