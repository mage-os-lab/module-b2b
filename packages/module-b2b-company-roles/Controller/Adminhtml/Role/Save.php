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
use MageOS\B2BCompanyRoles\Api\Data\CompanyRoleInterface;
use MageOS\B2BCompanyRoles\Api\Data\CompanyRoleInterfaceFactory;

class Save extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'MageOS_B2BCompanyRoles::roles';

    public function __construct(
        Context $context,
        private readonly CompanyRoleRepositoryInterface $roleRepository,
        private readonly CompanyRoleInterfaceFactory $roleFactory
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

        $roleId = isset($data['role_id']) ? (int) $data['role_id'] : null;

        try {
            $role = $roleId
                ? $this->roleRepository->get($roleId)
                : $this->roleFactory->create();

            $role->addData($this->normalize($data));
            $role = $this->roleRepository->save($role);

            $this->messageManager->addSuccessMessage(__('The role has been saved.'));

            if ($this->getRequest()->getParam('back')) {
                return $resultRedirect->setPath('*/*/edit', ['role_id' => $role->getRoleId()]);
            }

            return $resultRedirect->setPath('*/*/');
        } catch (NoSuchEntityException $e) {
            $this->messageManager->addErrorMessage(__('This role no longer exists.'));

            return $resultRedirect->setPath('*/*/');
        } catch (\Exception $e) {
            $this->messageManager->addErrorMessage($e->getMessage());

            return $roleId
                ? $resultRedirect->setPath('*/*/edit', ['role_id' => $roleId])
                : $resultRedirect->setPath('*/*/new');
        }
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function normalize(array $data): array
    {
        unset($data['form_key']);

        if (empty($data['role_id'])) {
            unset($data['role_id']);
        }

        // An empty company means a reusable template role (nullable company_id).
        if (isset($data[CompanyRoleInterface::COMPANY_ID]) && $data[CompanyRoleInterface::COMPANY_ID] === '') {
            $data[CompanyRoleInterface::COMPANY_ID] = null;
        }

        // The multiselect omits the key entirely when nothing is selected;
        // default to an empty set so deselecting every resource clears them.
        $data['resources'] = isset($data['resources']) ? array_values((array) $data['resources']) : [];

        return $data;
    }
}
