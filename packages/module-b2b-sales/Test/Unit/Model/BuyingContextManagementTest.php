<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BSales\Test\Unit\Model;

use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Framework\Api\SearchCriteria;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Api\SearchResultsInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Api\Data\CartSearchResultsInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\QuoteFactory;
use Magento\Store\Model\Store;
use MageOS\B2BCompany\Api\CompanyMemberRepositoryInterface;
use MageOS\B2BCompany\Api\CompanyRepositoryInterface;
use MageOS\B2BCompany\Api\CompanyUnitManagementInterface;
use MageOS\B2BCompany\Api\CompanyUnitRepositoryInterface;
use MageOS\B2BCompany\Api\Data\CompanyInterface;
use MageOS\B2BCompany\Api\Data\CompanyMemberInterface;
use MageOS\B2BCompany\Api\Data\CompanyUnitInterface;
use MageOS\B2BCompany\Model\CompanyStatus;
use MageOS\B2BSales\Api\Data\BuyingContextInterfaceFactory;
use MageOS\B2BSales\Model\BuyingContext;
use MageOS\B2BSales\Model\BuyingContextManagement;
use MageOS\B2BSales\Model\Config\BuyingContextConfig;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;

class BuyingContextManagementTest extends TestCase
{
    private CartRepositoryInterface&Stub $cartRepository;
    private CompanyRepositoryInterface&Stub $companyRepository;
    private CompanyMemberRepositoryInterface&Stub $memberRepository;
    private CompanyUnitRepositoryInterface&Stub $unitRepository;
    private CompanyUnitManagementInterface&Stub $unitManagement;
    private QuoteFactory&Stub $quoteFactory;
    private CustomerRepositoryInterface&Stub $customerRepository;
    private bool $privatePurchaseAllowed = true;
    private BuyingContextManagement $subject;

    protected function setUp(): void
    {
        $this->cartRepository = $this->createStub(CartRepositoryInterface::class);
        $this->companyRepository = $this->createStub(CompanyRepositoryInterface::class);
        $this->memberRepository = $this->createStub(CompanyMemberRepositoryInterface::class);
        $this->unitRepository = $this->createStub(CompanyUnitRepositoryInterface::class);
        $this->unitManagement = $this->createStub(CompanyUnitManagementInterface::class);
        $this->quoteFactory = $this->createStub(QuoteFactory::class);
        $this->customerRepository = $this->createStub(CustomerRepositoryInterface::class);

        $searchCriteriaBuilder = $this->createStub(SearchCriteriaBuilder::class);
        $searchCriteriaBuilder->method('addFilter')->willReturnSelf();
        $searchCriteriaBuilder->method('create')->willReturn($this->createStub(SearchCriteria::class));

        $contextFactory = $this->createStub(BuyingContextInterfaceFactory::class);
        $contextFactory->method('create')->willReturnCallback(
            static fn (array $a) => new BuyingContext($a['companyId'], $a['companyUnitId'], $a['companyMemberId'])
        );

        $config = $this->createStub(BuyingContextConfig::class);
        $config->method('isPrivatePurchaseAllowed')->willReturnCallback(fn () => $this->privatePurchaseAllowed);

        $this->subject = new BuyingContextManagement(
            $this->cartRepository,
            $this->companyRepository,
            $this->memberRepository,
            $this->unitRepository,
            $this->unitManagement,
            $searchCriteriaBuilder,
            $contextFactory,
            $this->quoteFactory,
            $this->customerRepository,
            $config
        );
    }

    public function testGetCartForContextReturnsTheExistingOptionCartStamped(): void
    {
        $data = [];
        $existing = $this->cart($data, customerId: 7);
        $this->cartRepository->method('getList')->willReturn($this->cartList($existing));
        $this->companyRepository->method('get')->willReturn($this->company());
        $this->memberRepository->method('getList')->willReturn($this->membersFound($this->member(10)));
        $this->unitManagement->method('getDefaultUnit')->willReturn($this->unit(unitId: 2, companyId: 5));
        // No creation when an option cart already exists.
        $this->quoteFactory->method('create')->willThrowException(new \RuntimeException('should not create'));

        $cart = $this->subject->getCartForContext(7, 1, 5);

        self::assertSame($existing, $cart);
        self::assertSame(5, $data['company_id']);
        self::assertSame(2, $data['company_unit_id']);
        self::assertSame(10, $data['company_member_id']);
    }

    public function testGetCartForContextCreatesAndStampsACartWhenNoneExists(): void
    {
        $data = [];
        $created = $this->cart($data, customerId: 7);
        $this->cartRepository->method('getList')->willReturn($this->cartList(null));
        $this->quoteFactory->method('create')->willReturn($created);
        $this->customerRepository->method('getById')->willReturn($this->createStub(CustomerInterface::class));
        $this->companyRepository->method('get')->willReturn($this->company());
        $this->memberRepository->method('getList')->willReturn($this->membersFound($this->member(10)));
        $this->unitManagement->method('getDefaultUnit')->willReturn($this->unit(unitId: 2, companyId: 5));

        $cart = $this->subject->getCartForContext(7, 1, 5);

        self::assertSame($created, $cart);
        self::assertSame(1, $data['is_active'], 'the created cart is active');
        self::assertSame(5, $data['company_id']);
        self::assertSame(2, $data['company_unit_id']);
    }

    public function testGetCartForContextResolvesThePersonalCart(): void
    {
        $data = ['company_id' => 5];
        $existing = $this->cart($data, customerId: 7);
        $this->cartRepository->method('getList')->willReturn($this->cartList($existing));

        $cart = $this->subject->getCartForContext(7, 1, null);

        self::assertSame($existing, $cart);
        self::assertNull($data['company_id'], 'personal option clears the company columns');
    }

    public function testItRejectsPersonalForAMemberWhenPrivatePurchasesAreDisabled(): void
    {
        $this->privatePurchaseAllowed = false;
        $this->memberRepository->method('getList')->willReturn($this->membersFound($this->member(10)));
        // Rejected before any cart is resolved.
        $this->cartRepository->method('getList')->willThrowException(new \RuntimeException('should not reach cart'));

        $this->expectException(LocalizedException::class);

        $this->subject->getCartForContext(7, 1, null);
    }

    public function testItAllowsPersonalForANonMemberWhenPrivatePurchasesAreDisabled(): void
    {
        $this->privatePurchaseAllowed = false;
        $this->memberRepository->method('getList')->willReturn($this->membersFound()); // no memberships
        $data = ['company_id' => 5];
        $existing = $this->cart($data, customerId: 7);
        $this->cartRepository->method('getList')->willReturn($this->cartList($existing));

        $cart = $this->subject->getCartForContext(7, 1, null);

        self::assertSame($existing, $cart);
        self::assertNull($data['company_id'], 'a non-member still gets their personal cart');
    }

    public function testItSetsAPersonalContextClearingTheColumns(): void
    {
        $data = ['company_id' => 5, 'company_unit_id' => 2, 'company_member_id' => 10];
        $quote = $this->cart($data, customerId: 7);

        $context = $this->subject->setContext($quote, null);

        self::assertNull($data['company_id']);
        self::assertNull($data['company_unit_id']);
        self::assertNull($data['company_member_id']);
        self::assertFalse(isset($data['customer_group_id']), 'B2B never touches the customer group');
        self::assertTrue($context->isPersonal());
        self::assertNull($context->getCompanyId());
    }

    public function testItSetsACompanyContextDerivingTheMemberAndDefaultingTheUnit(): void
    {
        $data = [];
        $quote = $this->cart($data, customerId: 7);
        $this->companyRepository->method('get')->willReturn($this->company());
        $this->memberRepository->method('getList')->willReturn($this->membersFound($this->member(10)));
        $this->unitManagement->method('getDefaultUnit')->willReturn($this->unit(unitId: 2, companyId: 5));

        $context = $this->subject->setContext($quote, 5);

        self::assertSame(5, $data['company_id']);
        self::assertSame(2, $data['company_unit_id'], 'defaults to the company default unit');
        self::assertSame(10, $data['company_member_id'], 'derived from the active membership');
        self::assertFalse(isset($data['customer_group_id']), 'B2B never touches the customer group');
        self::assertFalse($context->isPersonal());
        self::assertSame(5, $context->getCompanyId());
        self::assertSame(2, $context->getCompanyUnitId());
        self::assertSame(10, $context->getCompanyMemberId());
    }

    public function testItUsesAnExplicitUnitThatBelongsToTheCompany(): void
    {
        $data = [];
        $quote = $this->cart($data, customerId: 7);
        $this->companyRepository->method('get')->willReturn($this->company());
        $this->memberRepository->method('getList')->willReturn($this->membersFound($this->member(10)));
        $this->unitRepository->method('get')->willReturn($this->unit(unitId: 7, companyId: 5));

        $this->subject->setContext($quote, 5, 7);

        self::assertSame(7, $data['company_unit_id']);
    }

    public function testItRejectsAUnitFromAnotherCompany(): void
    {
        $data = [];
        $quote = $this->cart($data, customerId: 7);
        $this->companyRepository->method('get')->willReturn($this->company());
        $this->memberRepository->method('getList')->willReturn($this->membersFound($this->member(10)));
        $this->unitRepository->method('get')->willReturn($this->unit(unitId: 7, companyId: 99));

        $this->expectException(LocalizedException::class);

        $this->subject->setContext($quote, 5, 7);
    }

    public function testItRejectsAClosedUnit(): void
    {
        $data = [];
        $quote = $this->cart($data, customerId: 7);
        $this->companyRepository->method('get')->willReturn($this->company());
        $this->memberRepository->method('getList')->willReturn($this->membersFound($this->member(10)));
        $this->unitRepository->method('get')->willReturn($this->unit(unitId: 7, companyId: 5, active: false));

        $this->expectException(LocalizedException::class);

        $this->subject->setContext($quote, 5, 7);
    }

    public function testItRejectsAnUnapprovedCompany(): void
    {
        $data = [];
        $quote = $this->cart($data, customerId: 7);
        $this->companyRepository->method('get')->willReturn($this->company(status: CompanyStatus::PENDING));

        $this->expectException(LocalizedException::class);

        $this->subject->setContext($quote, 5);
    }

    public function testItRejectsBuyingOnTheWrongWebsite(): void
    {
        $data = [];
        $quote = $this->cart($data, customerId: 7, websiteId: 1);
        $this->companyRepository->method('get')->willReturn($this->company(websiteId: 2));

        $this->expectException(LocalizedException::class);

        $this->subject->setContext($quote, 5);
    }

    public function testItRejectsACustomerWhoIsNotAnActiveMember(): void
    {
        $data = [];
        $quote = $this->cart($data, customerId: 7);
        $this->companyRepository->method('get')->willReturn($this->company());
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
    private function cart(array &$bag, ?int $customerId, int $websiteId = 1): Quote&Stub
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
        $quote->method('getCustomer')->willReturn($customer);

        $store = $this->createStub(Store::class);
        $store->method('getWebsiteId')->willReturn($websiteId);
        $quote->method('getStore')->willReturn($store);

        return $quote;
    }

    private function company(int $status = CompanyStatus::APPROVED, ?int $websiteId = null): CompanyInterface&Stub
    {
        $company = $this->createStub(CompanyInterface::class);
        $company->method('getStatus')->willReturn($status);
        $company->method('getWebsiteId')->willReturn($websiteId);

        return $company;
    }

    private function member(int $memberId): CompanyMemberInterface&Stub
    {
        $member = $this->createStub(CompanyMemberInterface::class);
        $member->method('getMemberId')->willReturn($memberId);

        return $member;
    }

    private function unit(int $unitId, int $companyId, bool $active = true): CompanyUnitInterface&Stub
    {
        $unit = $this->createStub(CompanyUnitInterface::class);
        $unit->method('getUnitId')->willReturn($unitId);
        $unit->method('getCompanyId')->willReturn($companyId);
        $unit->method('isActive')->willReturn($active);

        return $unit;
    }

    private function membersFound(CompanyMemberInterface ...$members): SearchResultsInterface&Stub
    {
        $result = $this->createStub(SearchResultsInterface::class);
        $result->method('getItems')->willReturn($members);
        $result->method('getTotalCount')->willReturn(count($members));

        return $result;
    }

    private function cartList(?Quote $cart): CartSearchResultsInterface&Stub
    {
        $result = $this->createStub(CartSearchResultsInterface::class);
        $result->method('getItems')->willReturn($cart === null ? [] : [$cart]);

        return $result;
    }
}
