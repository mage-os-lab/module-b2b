<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BSales\Test\Unit\Model;

use Magento\Customer\Model\Session as CustomerSession;
use Magento\Framework\Api\SearchCriteria;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Api\SearchResultsInterface;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use MageOS\B2BCompany\Api\CompanyMemberRepositoryInterface;
use MageOS\B2BCompany\Api\CompanyRepositoryInterface;
use MageOS\B2BCompany\Api\Data\CompanyInterface;
use MageOS\B2BCompany\Api\Data\CompanyMemberInterface;
use MageOS\B2BCompany\Model\CompanyStatus;
use MageOS\B2BSales\Model\BuyingContextOption;
use MageOS\B2BSales\Model\BuyingContextOptions;
use MageOS\B2BSales\Model\Config\BuyingContextConfig;
use MageOS\B2BSales\Model\Session\BuyingContextSelection;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;

class BuyingContextOptionsTest extends TestCase
{
    private CustomerSession&Stub $customerSession;
    private CompanyMemberRepositoryInterface&Stub $memberRepository;
    private CompanyRepositoryInterface&Stub $companyRepository;
    private BuyingContextSelection&Stub $selection;
    private BuyingContextConfig&Stub $config;
    private BuyingContextOptions $subject;

    protected function setUp(): void
    {
        $this->customerSession = $this->createStub(CustomerSession::class);
        $this->memberRepository = $this->createStub(CompanyMemberRepositoryInterface::class);
        $this->companyRepository = $this->createStub(CompanyRepositoryInterface::class);
        $this->selection = $this->createStub(BuyingContextSelection::class);
        $this->config = $this->createStub(BuyingContextConfig::class);

        $scb = $this->createStub(SearchCriteriaBuilder::class);
        $scb->method('addFilter')->willReturnSelf();
        $scb->method('create')->willReturn($this->createStub(SearchCriteria::class));

        $store = $this->createStub(StoreInterface::class);
        $store->method('getId')->willReturn(1);
        $store->method('getWebsiteId')->willReturn(1);
        $storeManager = $this->createStub(StoreManagerInterface::class);
        $storeManager->method('getStore')->willReturn($store);

        $this->subject = new BuyingContextOptions(
            $this->customerSession,
            $this->memberRepository,
            $this->companyRepository,
            $scb,
            $this->selection,
            $this->config,
            $storeManager
        );
    }

    public function testNoOptionsForAGuest(): void
    {
        $this->customerSession->method('isLoggedIn')->willReturn(false);

        self::assertSame([], $this->subject->getForCurrentCustomer());
    }

    public function testNoOptionsForANonMember(): void
    {
        $this->loggedInWithMemberships();

        self::assertSame([], $this->subject->getForCurrentCustomer());
    }

    public function testPersonalPlusCompaniesWithTheSelectedOneMarkedCurrent(): void
    {
        $this->loggedInWithMemberships($this->member(5), $this->member(7));
        $this->companyRepository->method('get')->willReturnMap([
            [5, $this->company('Acme')],
            [7, $this->company('Globex')],
        ]);
        $this->config->method('isPrivatePurchaseAllowed')->willReturn(true);
        $this->selection->method('hasSelection')->willReturn(true);
        $this->selection->method('getCompanyId')->willReturn(7);

        $options = $this->subject->getForCurrentCustomer();

        self::assertCount(3, $options);
        $this->assertOption($options[0], null, 'Personal', isPersonal: true, isCurrent: false);
        $this->assertOption($options[1], 5, 'Acme', isPersonal: false, isCurrent: false);
        $this->assertOption($options[2], 7, 'Globex', isPersonal: false, isCurrent: true);
    }

    public function testPersonalIsCurrentWhenPersonalIsSelected(): void
    {
        $this->loggedInWithMemberships($this->member(5));
        $this->companyRepository->method('get')->willReturn($this->company('Acme'));
        $this->config->method('isPrivatePurchaseAllowed')->willReturn(true);
        $this->selection->method('hasSelection')->willReturn(true);
        $this->selection->method('getCompanyId')->willReturn(null);

        $options = $this->subject->getForCurrentCustomer();

        $this->assertOption($options[0], null, 'Personal', isPersonal: true, isCurrent: true);
    }

    public function testPersonalOmittedWhenPrivatePurchasesDisabled(): void
    {
        $this->loggedInWithMemberships($this->member(5));
        $this->companyRepository->method('get')->willReturn($this->company('Acme'));
        $this->config->method('isPrivatePurchaseAllowed')->willReturn(false);

        $options = $this->subject->getForCurrentCustomer();

        self::assertCount(1, $options);
        $this->assertOption($options[0], 5, 'Acme', isPersonal: false, isCurrent: false);
    }

    public function testDuplicateMembershipsCollapseToOneCompany(): void
    {
        $this->loggedInWithMemberships($this->member(5), $this->member(5));
        $this->companyRepository->method('get')->willReturn($this->company('Acme'));
        $this->config->method('isPrivatePurchaseAllowed')->willReturn(false);

        self::assertCount(1, $this->subject->getForCurrentCustomer());
    }

    public function testUnapprovedCompanyIsExcluded(): void
    {
        $this->loggedInWithMemberships($this->member(5), $this->member(7));
        $this->companyRepository->method('get')->willReturnMap([
            [5, $this->company('Acme', CompanyStatus::PENDING)],
            [7, $this->company('Globex')],
        ]);
        $this->config->method('isPrivatePurchaseAllowed')->willReturn(false);

        $options = $this->subject->getForCurrentCustomer();

        self::assertCount(1, $options);
        $this->assertOption($options[0], 7, 'Globex', isPersonal: false, isCurrent: false);
    }

    public function testCompanyOnAnotherWebsiteIsExcluded(): void
    {
        $this->loggedInWithMemberships($this->member(5), $this->member(7));
        $this->companyRepository->method('get')->willReturnMap([
            [5, $this->company('Acme', CompanyStatus::APPROVED, 2)],
            [7, $this->company('Globex', CompanyStatus::APPROVED, 1)],
        ]);
        $this->config->method('isPrivatePurchaseAllowed')->willReturn(false);

        $options = $this->subject->getForCurrentCustomer();

        self::assertCount(1, $options);
        $this->assertOption($options[0], 7, 'Globex', isPersonal: false, isCurrent: false);
    }

    private function loggedInWithMemberships(CompanyMemberInterface ...$members): void
    {
        $this->customerSession->method('isLoggedIn')->willReturn(true);
        $this->customerSession->method('getCustomerId')->willReturn(42);

        $result = $this->createStub(SearchResultsInterface::class);
        $result->method('getItems')->willReturn($members);
        $this->memberRepository->method('getList')->willReturn($result);
    }

    private function member(int $companyId): CompanyMemberInterface&Stub
    {
        $member = $this->createStub(CompanyMemberInterface::class);
        $member->method('getCompanyId')->willReturn($companyId);

        return $member;
    }

    private function company(
        string $name,
        int $status = CompanyStatus::APPROVED,
        ?int $websiteId = null
    ): CompanyInterface&Stub {
        $company = $this->createStub(CompanyInterface::class);
        $company->method('getName')->willReturn($name);
        $company->method('getStatus')->willReturn($status);
        $company->method('getWebsiteId')->willReturn($websiteId);

        return $company;
    }

    private function assertOption(
        BuyingContextOption $option,
        ?int $companyId,
        string $label,
        bool $isPersonal,
        bool $isCurrent
    ): void {
        self::assertSame($companyId, $option->getCompanyId());
        self::assertSame($label, $option->getLabel());
        self::assertSame($isPersonal, $option->isPersonal());
        self::assertSame($isCurrent, $option->isCurrent());
    }
}
