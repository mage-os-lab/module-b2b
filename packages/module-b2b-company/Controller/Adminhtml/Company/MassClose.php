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
use Magento\Ui\Component\MassAction\Filter;
use MageOS\B2BCompany\Api\CompanyManagementInterface;
use MageOS\B2BCompany\Model\ResourceModel\Company\CollectionFactory;

class MassClose extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'MageOS_B2BCompany::company_manage';

    public function __construct(
        Context $context,
        private readonly Filter $filter,
        private readonly CollectionFactory $collectionFactory,
        private readonly CompanyManagementInterface $companyManagement
    ) {
        parent::__construct($context);
    }

    public function execute(): ResultInterface
    {
        /** @var \Magento\Backend\Model\View\Result\Redirect $resultRedirect */
        $resultRedirect = $this->resultRedirectFactory->create();

        try {
            $collection = $this->filter->getCollection($this->collectionFactory->create());
            $closed = 0;
            foreach ($collection->getItems() as $company) {
                $this->companyManagement->close((int) $company->getId());
                $closed++;
            }
            $this->messageManager->addSuccessMessage(
                __('A total of %1 company(ies) have been closed.', $closed)
            );
        } catch (\Exception $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        }

        return $resultRedirect->setPath('*/*/');
    }
}
