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
use MageOS\B2BCompany\Api\CompanyUnitManagementInterface;
use MageOS\B2BCompany\Api\Data\CompanyInterface;
use MageOS\B2BCompany\Api\Data\CompanyInterfaceFactory;
use MageOS\B2BCompany\Model\Company\DataProvider;

class Save extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'MageOS_B2BCompany::company_manage';

    public function __construct(
        Context $context,
        private readonly CompanyRepositoryInterface $companyRepository,
        private readonly CompanyInterfaceFactory $companyFactory,
        private readonly CompanyPaymentMethodManagementInterface $paymentMethods,
        private readonly CompanyUnitManagementInterface $unitManagement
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

            $savedId = (int) $company->getEntityId();
            $this->paymentMethods->setAllowedMethodCodes($savedId, $this->methodCodes($data, 'payment_methods'));
            $this->saveUnitMethodCodes($savedId, $data);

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
        unset($data['form_key'], $data['payment_methods'], $data[DataProvider::UNIT_FIELDS_MARKER]);

        // The per-unit allow-list fields are generated, not company columns.
        foreach (array_keys($data) as $key) {
            if (str_starts_with((string) $key, DataProvider::UNIT_FIELD_PREFIX)) {
                unset($data[$key]);
            }
        }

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
     * Persist each unit's own allow-list, but only for the units the form showed
     * (per its {@see DataProvider::UNIT_FIELDS_MARKER}). A unit on the form whose
     * multiselect came back empty is cleared deliberately; a unit that was never
     * on the form — e.g. activated after the form loaded — is left untouched, so
     * an unrelated company save cannot wipe its restriction. Intersected with the
     * company's current units so a tampered marker cannot reach another company.
     *
     * @param array<string, mixed> $data
     */
    private function saveUnitMethodCodes(int $companyId, array $data): void
    {
        $unitsOnForm = $this->submittedUnitIds($data);
        if ($unitsOnForm === []) {
            // No per-unit fields were part of this submission (a new company, or a
            // form from before this field existed): leave every unit's list alone.
            return;
        }

        foreach ($this->unitManagement->getUnits($companyId) as $unit) {
            $unitId = (int) $unit->getUnitId();
            if (!in_array($unitId, $unitsOnForm, true)) {
                continue;
            }
            $codes = $this->methodCodes($data, DataProvider::unitField($unitId));
            $this->paymentMethods->setAllowedMethodCodes($companyId, $codes, $unitId);
        }
    }

    /**
     * The unit ids the form presented per-unit fields for, from the marker field.
     *
     * @param array<string, mixed> $data
     * @return int[]
     */
    private function submittedUnitIds(array $data): array
    {
        $marker = $data[DataProvider::UNIT_FIELDS_MARKER] ?? '';
        if (!is_string($marker) || $marker === '') {
            return [];
        }

        $ids = array_map('intval', explode(',', $marker));

        return array_values(array_filter($ids, static fn (int $id): bool => $id > 0));
    }

    /**
     * The selected allow-list method codes at $key, if any (the field is a
     * multiselect, so an unselected one is absent from the POST).
     *
     * @param array<string, mixed> $data
     * @return string[]
     */
    private function methodCodes(array $data, string $key): array
    {
        $codes = $data[$key] ?? [];

        return is_array($codes) ? array_map('strval', $codes) : [];
    }
}
