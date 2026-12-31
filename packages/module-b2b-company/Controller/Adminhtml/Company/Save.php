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
use MageOS\B2BCompany\Api\CompanyPaymentMethodManagementInterface;
use MageOS\B2BCompany\Api\CompanyRepositoryInterface;
use MageOS\B2BCompany\Api\Data\CompanyInterface;
use MageOS\B2BCompany\Api\Data\CompanyInterfaceFactory;

class Save extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'MageOS_B2BCompany::company_manage';

    public function __construct(
        Context $context,
        private readonly CompanyRepositoryInterface $companyRepository,
        private readonly CompanyInterfaceFactory $companyFactory,
        private readonly CompanyPaymentMethodManagementInterface $paymentMethods
    ) {
        parent::__construct($context);
    }

    public function execute(): ResultInterface
    {
        /** @var \Magento\Backend\Model\View\Result\Redirect $resultRedirect */
        $resultRedirect = $this->resultRedirectFactory->create();
        $data = $this->getRequest()->getPostValue();

        if (!$data) {
            return $resultRedirect->setPath('*/*/');
        }

        $companyId = isset($data['entity_id']) ? (int) $data['entity_id'] : null;

        try {
            $company = $companyId
                ? $this->companyRepository->get($companyId)
                : $this->companyFactory->create();

            $company->addData($this->normalize($data));
            $company = $this->companyRepository->save($company);

            $this->paymentMethods->setAllowedMethodCodes((int) $company->getEntityId(), $this->methodCodes($data));

            $this->messageManager->addSuccessMessage(__('The company has been saved.'));

            if ($this->getRequest()->getParam('back')) {
                return $resultRedirect->setPath('*/*/edit', ['entity_id' => $company->getEntityId()]);
            }

            return $resultRedirect->setPath('*/*/');
        } catch (NoSuchEntityException $e) {
            $this->messageManager->addErrorMessage(__('This company no longer exists.'));

            return $resultRedirect->setPath('*/*/');
        } catch (\Exception $e) {
            $this->messageManager->addErrorMessage($e->getMessage());

            return $companyId
                ? $resultRedirect->setPath('*/*/edit', ['entity_id' => $companyId])
                : $resultRedirect->setPath('*/*/new');
        }
    }

    /**
     * Normalize form input to typed column values.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function normalize(array $data): array
    {
        unset($data['form_key'], $data['payment_methods']);

        if (empty($data['entity_id'])) {
            unset($data['entity_id']);
        }

        foreach ([CompanyInterface::WEBSITE_ID, CompanyInterface::MAIN_MEMBER_ID] as $nullableInt) {
            if (isset($data[$nullableInt]) && $data[$nullableInt] === '') {
                $data[$nullableInt] = null;
            }
        }

        return $data;
    }

    /**
     * The selected allow-list method codes, if any (the field is a multiselect).
     *
     * @param array<string, mixed> $data
     * @return string[]
     */
    private function methodCodes(array $data): array
    {
        $codes = $data['payment_methods'] ?? [];

        return is_array($codes) ? array_map('strval', $codes) : [];
    }
}
