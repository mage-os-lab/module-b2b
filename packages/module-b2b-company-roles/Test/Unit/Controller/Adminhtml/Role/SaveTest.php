<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompanyRoles\Test\Unit\Controller\Adminhtml\Role;

use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Request\Http;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Message\ManagerInterface;
use MageOS\B2BCompanyRoles\Api\CompanyRoleRepositoryInterface;
use MageOS\B2BCompanyRoles\Api\Data\CompanyRoleInterface;
use MageOS\B2BCompanyRoles\Api\Data\CompanyRoleInterfaceFactory;
use MageOS\B2BCompany\Model\BaseRolePermissions;
use MageOS\B2BCompanyRoles\Controller\Adminhtml\Role\Save;
use MageOS\B2BCompanyRoles\Model\CapabilityRegistry;
use MageOS\B2BCompanyRoles\Model\CompanyRole;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;

class SaveTest extends TestCase
{
    private Http&Stub $request;
    private ManagerInterface&MockObject $messageManager;
    private Redirect&MockObject $redirect;
    private CompanyRoleRepositoryInterface&MockObject $roleRepository;
    private Save $controller;

    protected function setUp(): void
    {
        $this->request = $this->createStub(Http::class);
        $this->request->method('getParam')->willReturn(null);

        $this->messageManager = $this->createMock(ManagerInterface::class);
        $this->redirect = $this->createMock(Redirect::class);
        $this->redirect->method('setPath')->willReturnSelf();

        $redirectFactory = $this->createStub(RedirectFactory::class);
        $redirectFactory->method('create')->willReturn($this->redirect);

        $context = $this->createStub(Context::class);
        $context->method('getRequest')->willReturn($this->request);
        $context->method('getMessageManager')->willReturn($this->messageManager);
        $context->method('getResultRedirectFactory')->willReturn($redirectFactory);

        $this->roleRepository = $this->createMock(CompanyRoleRepositoryInterface::class);

        $roleFactory = $this->createStub(CompanyRoleInterfaceFactory::class);
        $roleFactory->method('create')->willReturn($this->createStub(CompanyRole::class));

        $this->controller = new Save(
            $context,
            $this->roleRepository,
            $roleFactory,
            new CapabilityRegistry(['Purchasing' => ['manage_purchasing' => 'Manage purchasing']]),
            new BaseRolePermissions()
        );
    }

    public function testItSavesAValidRole(): void
    {
        $this->request->method('getPostValue')->willReturn([
            'company_id' => '7',
            'code' => 'approver',
            'name' => 'Approver',
            'resources' => ['manage_purchasing'],
        ]);
        $this->roleRepository->method('getByCode')->with(7, 'approver')->willReturn(null);

        $role = $this->createStub(CompanyRole::class);
        $this->roleRepository->expects(self::once())->method('save')->willReturn($role);
        $this->messageManager->expects(self::once())->method('addSuccessMessage');
        $this->messageManager->expects(self::never())->method('addErrorMessage');
        $this->redirect->expects(self::once())->method('setPath')->with('*/*/')->willReturnSelf();

        $this->controller->execute();
    }

    public function testItRejectsAnUndeclaredCapability(): void
    {
        $this->request->method('getPostValue')->willReturn([
            'company_id' => '7',
            'code' => 'approver',
            'name' => 'Approver',
            'resources' => ['not_a_capability'],
        ]);

        $this->roleRepository->expects(self::never())->method('save');
        $this->messageManager->expects(self::once())->method('addErrorMessage');
        $this->redirect->expects(self::once())->method('setPath')->with('*/*/new')->willReturnSelf();

        $this->controller->execute();
    }

    public function testItRejectsADuplicateCodeWithinTheCompany(): void
    {
        $this->request->method('getPostValue')->willReturn([
            'company_id' => '7',
            'code' => 'approver',
            'name' => 'Approver',
            'resources' => ['manage_purchasing'],
        ]);

        $existing = $this->createStub(CompanyRoleInterface::class);
        $existing->method('getRoleId')->willReturn(5);
        $this->roleRepository->method('getByCode')->with(7, 'approver')->willReturn($existing);

        $this->roleRepository->expects(self::never())->method('save');
        $this->messageManager->expects(self::once())->method('addErrorMessage');
        $this->redirect->expects(self::once())->method('setPath')->with('*/*/new')->willReturnSelf();

        $this->controller->execute();
    }

    /**
     * A base code (admin, buyer) carries built-in permissions a role row cannot
     * change, so the controller must refuse to persist a custom role that reuses
     * one rather than store a grant the resolver will silently ignore.
     */
    public function testItRejectsAReservedBaseCode(): void
    {
        $this->request->method('getPostValue')->willReturn([
            'company_id' => '7',
            'code' => 'buyer',
            'name' => 'Buyer',
            'resources' => ['manage_purchasing'],
        ]);

        $this->roleRepository->expects(self::never())->method('getByCode');
        $this->roleRepository->expects(self::never())->method('save');
        $this->messageManager->expects(self::once())->method('addErrorMessage');
        $this->redirect->expects(self::once())->method('setPath')->with('*/*/new')->willReturnSelf();

        $this->controller->execute();
    }
}
