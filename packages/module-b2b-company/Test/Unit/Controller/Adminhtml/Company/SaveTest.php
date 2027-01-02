<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Test\Unit\Controller\Adminhtml\Company;

use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Request\Http;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Message\ManagerInterface;
use MageOS\B2BCompany\Api\CompanyPaymentMethodManagementInterface;
use MageOS\B2BCompany\Api\CompanyRepositoryInterface;
use MageOS\B2BCompany\Api\CompanyUnitManagementInterface;
use MageOS\B2BCompany\Api\Data\CompanyInterfaceFactory;
use MageOS\B2BCompany\Api\Data\CompanyUnitInterface;
use MageOS\B2BCompany\Controller\Adminhtml\Company\Save;
use MageOS\B2BCompany\Model\Company;
use MageOS\B2BCompany\Model\Company\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;

/**
 * Focused on how the per-unit payment-method allow-lists are persisted: only the
 * units the form actually presented are written, so an unrelated company save
 * can neither wipe a unit that was never on the form nor skip a deliberate clear.
 */
class SaveTest extends TestCase
{
    private Http&Stub $request;
    private CompanyRepositoryInterface&MockObject $companyRepository;
    private CompanyPaymentMethodManagementInterface&MockObject $paymentMethods;
    private CompanyUnitManagementInterface&Stub $unitManagement;
    private Save $controller;

    /** @var array<int, array{company: int, codes: string[], unit: int|null}> */
    private array $writes = [];

    protected function setUp(): void
    {
        $this->request = $this->createStub(Http::class);
        $this->request->method('getParam')->willReturn(null);

        $redirect = $this->createStub(Redirect::class);
        $redirect->method('setPath')->willReturnSelf();
        $redirectFactory = $this->createStub(RedirectFactory::class);
        $redirectFactory->method('create')->willReturn($redirect);

        $context = $this->createStub(Context::class);
        $context->method('getRequest')->willReturn($this->request);
        $context->method('getMessageManager')->willReturn($this->createStub(ManagerInterface::class));
        $context->method('getResultRedirectFactory')->willReturn($redirectFactory);

        $this->companyRepository = $this->createMock(CompanyRepositoryInterface::class);
        $company = $this->createStub(Company::class);
        $company->method('getEntityId')->willReturn(7);
        $this->companyRepository->expects(self::once())->method('get')->willReturn($company);
        $this->companyRepository->expects(self::once())->method('save')->willReturn($company);

        $this->paymentMethods = $this->createMock(CompanyPaymentMethodManagementInterface::class);
        $this->writes = [];
        $this->paymentMethods->expects(self::atLeastOnce())->method('setAllowedMethodCodes')
            ->willReturnCallback(function (int $companyId, array $codes, ?int $unitId = null): void {
                $this->writes[] = ['company' => $companyId, 'codes' => $codes, 'unit' => $unitId];
            });

        $this->unitManagement = $this->createStub(CompanyUnitManagementInterface::class);

        $this->controller = new Save(
            $context,
            $this->companyRepository,
            $this->createStub(CompanyInterfaceFactory::class),
            $this->paymentMethods,
            $this->unitManagement
        );
    }

    public function testItPreservesAUnitThatWasNeverOnTheForm(): void
    {
        // The form presented only unit 2, but unit 9 has since been activated.
        $this->unitManagement->method('getUnits')->willReturn([$this->unit(2), $this->unit(9)]);
        $this->request->method('getPostValue')->willReturn([
            'entity_id' => '7',
            'name' => 'Acme',
            'payment_methods' => ['checkmo'],
            DataProvider::UNIT_FIELDS_MARKER => '2',
            DataProvider::unitField(2) => ['checkmo'],
        ]);

        $this->controller->execute();

        // Unit 2 is written; unit 9 — absent from the form — is left untouched.
        self::assertContains(2, $this->unitsWritten());
        self::assertNotContains(9, $this->unitsWritten());
    }

    public function testItClearsAUnitLeftEmptyOnTheForm(): void
    {
        // Both units were on the form; unit 9's multiselect came back empty.
        $this->unitManagement->method('getUnits')->willReturn([$this->unit(2), $this->unit(9)]);
        $this->request->method('getPostValue')->willReturn([
            'entity_id' => '7',
            'name' => 'Acme',
            'payment_methods' => ['checkmo'],
            DataProvider::UNIT_FIELDS_MARKER => '2,9',
            DataProvider::unitField(2) => ['checkmo'],
            // unit_payment_method_9 deliberately absent → a clear.
        ]);

        $this->controller->execute();

        self::assertSame(['checkmo'], $this->codesFor(2));
        self::assertSame([], $this->codesFor(9));
    }

    public function testItWritesThePerUnitSelection(): void
    {
        $this->unitManagement->method('getUnits')->willReturn([$this->unit(2)]);
        $this->request->method('getPostValue')->willReturn([
            'entity_id' => '7',
            'name' => 'Acme',
            'payment_methods' => [],
            DataProvider::UNIT_FIELDS_MARKER => '2',
            DataProvider::unitField(2) => ['checkmo', 'banktransfer'],
        ]);

        $this->controller->execute();

        self::assertSame(['checkmo', 'banktransfer'], $this->codesFor(2));
    }

    public function testItTouchesNoUnitWhenThePerUnitFieldsWereNotSubmitted(): void
    {
        // An older form, or a save that carried no per-unit section at all.
        $this->unitManagement->method('getUnits')->willReturn([$this->unit(2), $this->unit(9)]);
        $this->request->method('getPostValue')->willReturn([
            'entity_id' => '7',
            'name' => 'Acme',
            'payment_methods' => ['checkmo'],
        ]);

        $this->controller->execute();

        // Only the company-wide write (unit null) happened; no unit was touched.
        self::assertSame([null], $this->unitsWritten());
    }

    /**
     * @return array<int, int|null>
     */
    private function unitsWritten(): array
    {
        return array_column($this->writes, 'unit');
    }

    /**
     * @return string[]
     */
    private function codesFor(int $unitId): array
    {
        foreach ($this->writes as $write) {
            if ($write['unit'] === $unitId) {
                return $write['codes'];
            }
        }

        self::fail("setAllowedMethodCodes was not called for unit {$unitId}");
    }

    private function unit(int $unitId): CompanyUnitInterface&Stub
    {
        $unit = $this->createStub(CompanyUnitInterface::class);
        $unit->method('getUnitId')->willReturn($unitId);

        return $unit;
    }
}
