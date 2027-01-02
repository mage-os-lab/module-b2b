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
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use MageOS\B2BCompany\Model\BaseRolePermissions;
use MageOS\B2BCompanyRoles\Api\CompanyRoleRepositoryInterface;
use MageOS\B2BCompanyRoles\Api\Data\CompanyRoleInterface;
use MageOS\B2BCompanyRoles\Api\Data\CompanyRoleInterfaceFactory;
use MageOS\B2BCompanyRoles\Model\CapabilityRegistry;

class Save extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'MageOS_B2BCompanyRoles::roles';

    public function __construct(
        Context $context,
        private readonly CompanyRoleRepositoryInterface $roleRepository,
        private readonly CompanyRoleInterfaceFactory $roleFactory,
        private readonly CapabilityRegistry $capabilityRegistry,
        private readonly BaseRolePermissions $baseRolePermissions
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

            $normalized = $this->normalize($data);
            $companyId = $this->companyId($normalized);

            $code = (string) ($normalized[CompanyRoleInterface::CODE] ?? '');
            $this->assertResourcesAreDeclared($normalized['resources']);
            $this->assertCodeIsNotReserved($code);
            $this->assertCodeIsUnique($companyId, $code, $roleId);

            $role->addData($normalized);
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

    /**
     * @param array<string, mixed> $normalized
     */
    private function companyId(array $normalized): ?int
    {
        $value = $normalized[CompanyRoleInterface::COMPANY_ID] ?? null;

        return ($value === null || $value === '') ? null : (int) $value;
    }

    /**
     * Every granted token must be a declared capability, mirroring the GraphQL
     * ResourceValidator so the admin cannot persist an undeclared permission
     * (e.g. via a crafted POST that bypasses the picker's option list).
     *
     * @param array<int, mixed> $resources
     * @throws LocalizedException
     */
    private function assertResourcesAreDeclared(array $resources): void
    {
        foreach ($resources as $token) {
            if (!$this->capabilityRegistry->has((string) $token)) {
                throw new LocalizedException(__('Unknown capability "%1".', (string) $token));
            }
        }
    }

    /**
     * The base codes (admin, buyer) carry fixed, built-in permissions that a
     * company role row can neither grant nor revoke, so a custom role must not
     * reuse them — otherwise its resources would persist yet be silently ignored
     * by the resolver. {@see BaseRolePermissions}
     *
     * @throws LocalizedException
     */
    private function assertCodeIsNotReserved(string $code): void
    {
        if ($this->baseRolePermissions->appliesTo($code)) {
            throw new LocalizedException(
                __('The code "%1" is reserved for a built-in role and cannot be used for a custom role.', $code)
            );
        }
    }

    /**
     * A friendlier guard than the (company_id, code) unique key: report the
     * clash in plain language instead of surfacing a raw SQL integrity error.
     * Template roles (null company) are not constrained by the key for NULL
     * company_id, so only company-scoped codes are checked.
     *
     * @throws LocalizedException
     */
    private function assertCodeIsUnique(?int $companyId, string $code, ?int $roleId): void
    {
        if ($companyId === null || $code === '') {
            return;
        }

        $existing = $this->roleRepository->getByCode($companyId, $code);
        if ($existing !== null && (int) $existing->getRoleId() !== $roleId) {
            throw new LocalizedException(
                __('A role with code "%1" already exists for this company.', $code)
            );
        }
    }
}
