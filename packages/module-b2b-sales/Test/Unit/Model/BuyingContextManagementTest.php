<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BSales\Test\Unit\Model;

use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Framework\Api\SearchCriteria;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Api\SearchResultsInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Model\Quote;
use MageOS\B2BCompany\Api\CompanyMemberRepositoryInterface;
use MageOS\B2BCompany\Api\CompanyRepositoryInterface;
use MageOS\B2BCompany\Api\CompanyUnitManagementInterface;
use MageOS\B2BCompany\Api\CompanyUnitRepositoryInterface;
use MageOS\B2BCompany\Api\Data\CompanyInterface;
use MageOS\B2BCompany\Api\Data\CompanyMemberInterface;
use MageOS\B2BCompany\Api\Data\CompanyUnitInterface;
use MageOS\B2BSales\Api\Data\BuyingContextInterfaceFactory;
use MageOS\B2BSales\Model\BuyingContext;
use MageOS\B2BSales\Model\BuyingContextManagement;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;

class BuyingContextManagementTest extends TestCase
{
    private CartRepositoryInterface&Stub $cartRepository;
    private CompanyRepositoryInterface&Stub $companyRepository;
    private CompanyMemberRepositoryInterface&Stub $memberRepository;
    private CompanyUnitRepositoryInterface&Stub $unitRepository;
    private CompanyUnitManagementInterface&Stub $unitManagement;
    private BuyingContextManagement $subject;

    protected function setUp(): void
    {
        $this->cartRepository = $this->createStub(CartRepositoryInterface::class);
        $this->companyRepository = $this->createStub(CompanyRepositoryInterface::class);
        $this->memberRepository = $this->createStub(CompanyMemberRepositoryInterface::class);
        $this->unitRepository = $this->createStub(CompanyUnitRepositoryInterface::class);
        $this->unitManagement = $this->createStub(CompanyUnitManagementInterface::class);

        $searchCriteriaBuilder = $this->createStub(SearchCriteriaBuilder::class);
        $searchCriteriaBuilder->method('addFilter')->willReturnSelf();
        $searchCriteriaBuilder->method('create')->willReturn($this->createStub(SearchCriteria::class));

        $contextFactory = $this->createStub(BuyingContextInterfaceFactory::class);
        $contextFactory->method('create')->willReturnCallback(
            static fn (array $a) => new BuyingContext($a['companyId'], $a['companyUnitId'], $a['companyMemberId'])
        );

        $this->subject = new BuyingContextManagement(
            $this->cartRepository,
            $this->companyRepository,
            $this->memberRepository,
            $this->unitRepository,
            $this->unitManagement,
            $searchCriteriaBuilder,
            $contextFactory
        );
    }

    public function testItSetsAPersonalContextClearingColumnsAndRevertingTheGroup(): void
    {
        $data = ['company_id' => 5, 'company_unit_id' => 2, 'company_member_id' => 10, 'customer_group_id' => 4];
        $quote = $this->cart($data, customerId: 7, customerGroupId: 1);

        $context = $this->subject->setContext($quote, null);

        self::assertNull($data['company_id']);
        self::assertNull($data['company_unit_id']);
        self::assertNull($data['company_member_id']);
        self::assertSame(1, $data['customer_group_id'], 'reverts to the customer group');
        self::assertTrue($context->isPersonal());
        self::assertNull($context->getCompanyId());
    }

    public function testItSetsACompanyContextDerivingTheMemberDefaultingTheUnitAndSwitchingTheGroup(): void
    {
        $data = [];
        $quote = $this->cart($data, customerId: 7);
        $this->companyRepository->method('get')->willReturn($this->company(groupId: 4));
        $this->memberRepository->method('getList')->willReturn($this->membersFound($this->member(10)));
        $this->unitManagement->method('getDefaultUnit')->willReturn($this->unit(unitId: 2, companyId: 5));

        $context = $this->subject->setContext($quote, 5);

        self::assertSame(5, $data['company_id']);
        self::assertSame(2, $data['company_unit_id'], 'defaults to the company default unit');
        self::assertSame(10, $data['company_member_id'], 'derived from the active membership');
        self::assertSame(4, $data['customer_group_id'], 'switches to the company price group');
        self::assertFalse($context->isPersonal());
        self::assertSame(5, $context->getCompanyId());
        self::assertSame(2, $context->getCompanyUnitId());
        self::assertSame(10, $context->getCompanyMemberId());
    }

    public function testItUsesAnExplicitUnitThatBelongsToTheCompany(): void
    {
        $data = [];
        $quote = $this->cart($data, customerId: 7);
        $this->companyRepository->method('get')->willReturn($this->company(groupId: null));
        $this->memberRepository->method('getList')->willReturn($this->membersFound($this->member(10)));
        $this->unitRepository->method('get')->willReturn($this->unit(unitId: 7, companyId: 5));

        $this->subject->setContext($quote, 5, 7);

        self::assertSame(7, $data['company_unit_id']);
        self::assertFalse(isset($data['customer_group_id']), 'no group change when the company has none');
    }

    public function testItRejectsAUnitFromAnotherCompany(): void
    {
        $data = [];
        $quote = $this->cart($data, customerId: 7);
        $this->companyRepository->method('get')->willReturn($this->company(groupId: 4));
        $this->memberRepository->method('getList')->willReturn($this->membersFound($this->member(10)));
        $this->unitRepository->method('get')->willReturn($this->unit(unitId: 7, companyId: 99));

        $this->expectException(LocalizedException::class);

        $this->subject->setContext($quote, 5, 7);
    }

    public function testItRejectsACustomerWhoIsNotAnActiveMember(): void
    {
        $data = [];
        $quote = $this->cart($data, customerId: 7);
        $this->companyRepository->method('get')->willReturn($this->company(groupId: 4));
        $this->memberRepository->method('getList')->willReturn($this->membersFound());

        $this->expectException(LocalizedException::class);

        $this->subject->setContext($quote, 5);
    }

    public function testItRejectsAGuestCartBuyingAsACompany(): void
    {
        $data = [];
        $quote = $this->cart($data, customerId: null);

        $this->expectException(LocalizedException::class);

        $this->subject->setContext($quote, 5);
    }

    public function testGetContextReadsTheColumns(): void
    {
        $data = ['company_id' => 5, 'company_unit_id' => 2, 'company_member_id' => 10];
        $quote = $this->cart($data, customerId: 7);

        $context = $this->subject->getContext($quote);

        self::assertSame(5, $context->getCompanyId());
        self::assertSame(2, $context->getCompanyUnitId());
        self::assertSame(10, $context->getCompanyMemberId());
        self::assertFalse($context->isPersonal());
    }

    /**
     * A Quote stub whose get/setData is backed by the given array (by reference),
     * so a test asserts the resulting column state rather than brittle call
     * expectations.
     *
     * @param array<string, mixed> $bag
     * @return Quote&Stub
     */
    private function cart(array &$bag, ?int $customerId, int $customerGroupId = 1): Quote&Stub
    {
        $quote = $this->createStub(Quote::class);
        $quote->method('getData')->willReturnCallback(
            function (string $key = '', $index = null) use (&$bag) {
                return $bag[$key] ?? null;
            }
        );
        $quote->method('setData')->willReturnCallback(
            function ($key, $value = null) use (&$bag, $quote) {
                $bag[$key] = $value;
                return $quote;
            }
        );

        $customer = $this->createStub(CustomerInterface::class);
        $customer->method('getId')->willReturn($customerId);
        $customer->method('getGroupId')->willReturn($customerGroupId);
        $quote->method('getCustomer')->willReturn($customer);

        return $quote;
    }

    private function company(?int $groupId): CompanyInterface&Stub
    {
        $company = $this->createStub(CompanyInterface::class);
        $company->method('getCustomerGroupId')->willReturn($groupId);

        return $company;
    }

    private function member(int $memberId): CompanyMemberInterface&Stub
    {
        $member = $this->createStub(CompanyMemberInterface::class);
        $member->method('getMemberId')->willReturn($memberId);

        return $member;
    }

    private function unit(int $unitId, int $companyId): CompanyUnitInterface&Stub
    {
        $unit = $this->createStub(CompanyUnitInterface::class);
        $unit->method('getUnitId')->willReturn($unitId);
        $unit->method('getCompanyId')->willReturn($companyId);

        return $unit;
    }

    private function membersFound(CompanyMemberInterface ...$members): SearchResultsInterface&Stub
    {
        $result = $this->createStub(SearchResultsInterface::class);
        $result->method('getItems')->willReturn($members);

        return $result;
    }
}
