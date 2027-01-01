<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Test\Unit\Model;

use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Api\SearchResultsInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Lock\LockManagerInterface;
use Magento\Framework\Math\Random;
use Magento\Framework\Stdlib\DateTime\DateTime;
use MageOS\B2BCompany\Api\CompanyMemberRepositoryInterface;
use MageOS\B2BCompany\Api\Data\CompanyMemberInterface;
use MageOS\B2BCompany\Api\Data\CompanyMemberInterfaceFactory;
use MageOS\B2BCompany\Model\CompanyMemberManagement;
use MageOS\B2BCompany\Model\Invite\InviteTokenManager;
use MageOS\B2BCompany\Model\MemberStatus;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;

/**
 * Covers the membership lifecycle: invite() refuses an address that is already
 * active — matched by its email OR by the customer account that owns it, across
 * every matching row — reuses one row per address under a per-address lock, and
 * rotates the link on every issue; acceptInvite()'s valid token is necessary but
 * not sufficient — the link must be unexpired and the signed-in customer must own
 * the invited address.
 */
class CompanyMemberManagementTest extends TestCase
{
    /** A fixed "now" so the expiry arithmetic is deterministic. */
    private const NOW = '2027-06-01 12:00:00';
    private const RECENT = '2027-06-01 09:00:00';       // 3 hours ago
    private const LONG_AGO = '2027-05-20 12:00:00';     // 12 days ago (> 7-day default)
    private const NONCE = 'deterministic-test-nonce-value1';

    private CompanyMemberInterfaceFactory&MockObject $memberFactory;
    private CompanyMemberRepositoryInterface&MockObject $memberRepository;
    private CustomerRepositoryInterface&MockObject $customerRepository;
    private InviteTokenManager&Stub $tokenManager;
    private SearchCriteriaBuilder&Stub $searchCriteriaBuilder;
    private CompanyMemberManagement $subject;

    protected function setUp(): void
    {
        $this->memberFactory = $this->createMock(CompanyMemberInterfaceFactory::class);
        $this->memberRepository = $this->createMock(CompanyMemberRepositoryInterface::class);
        $this->customerRepository = $this->createMock(CustomerRepositoryInterface::class);
        $this->tokenManager = $this->createStub(InviteTokenManager::class);

        $this->searchCriteriaBuilder = $this->createStub(SearchCriteriaBuilder::class);
        $this->searchCriteriaBuilder->method('addFilter')->willReturnSelf();
        $this->searchCriteriaBuilder->method('create')
            ->willReturn($this->createStub(SearchCriteriaInterface::class));

        $this->subject = $this->newSubject($this->grantingLock(), $this->fixedNonce());
    }

    public function testInvitingANewAddressCreatesAPendingMembership(): void
    {
        $this->memberRepository->method('getList')->willReturn($this->members([]));
        $this->noCustomerFor();

        $member = $this->createMock(CompanyMemberInterface::class);
        $member->method('setCompanyId')->willReturnSelf();
        $member->method('setInviteEmail')->willReturnSelf();
        $member->method('setRoleCode')->with('buyer')->willReturnSelf();
        $member->expects(self::once())->method('setStatus')->with(MemberStatus::INVITED)->willReturnSelf();
        $member->expects(self::once())->method('setInvitedAt')->with(self::NOW)->willReturnSelf();
        $member->expects(self::once())->method('setInviteNonce')->with(self::NONCE)->willReturnSelf();

        $this->memberFactory->expects(self::once())->method('create')->willReturn($member);
        $this->memberRepository->expects(self::once())->method('save')->with($member)->willReturn($member);

        self::assertSame($member, $this->subject->invite(7, 'new@corp.test'));
    }

    public function testReInvitingReusesTheExistingRowAndReissuesIt(): void
    {
        $existing = $this->invitedMember('pending@corp.test');
        $existing->expects(self::once())->method('setRoleCode')->with('admin')->willReturnSelf();
        $existing->expects(self::once())->method('setStatus')->with(MemberStatus::INVITED)->willReturnSelf();
        $existing->expects(self::once())->method('setInvitedAt')->with(self::NOW)->willReturnSelf();

        $this->memberRepository->method('getList')->willReturn($this->members([$existing]));
        $this->noCustomerFor();
        // The row is reused, never a second one created.
        $this->memberFactory->expects(self::never())->method('create');
        $this->memberRepository->expects(self::once())->method('save')->with($existing)->willReturn($existing);

        self::assertSame($existing, $this->subject->invite(7, 'pending@corp.test', 'admin'));
    }

    public function testAnActiveMemberCannotBeReInvited(): void
    {
        $active = $this->activeMember(1);

        $this->memberRepository->method('getList')->willReturn($this->members([$active]));
        $this->noCustomerFor();
        $this->memberFactory->expects(self::never())->method('create');
        $this->memberRepository->expects(self::never())->method('save');

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('already an active member');

        $this->subject->invite(7, 'joined@corp.test');
    }

    public function testAnActiveMemberLinkedByCustomerIdWithNoInviteEmailCannotBeReInvited(): void
    {
        // The address matches no invite_email row, but the customer who owns it is
        // already an active member (joined without an invite email). The email
        // query returns nothing; the customer-id query finds the active row.
        $activeByCustomer = $this->activeMember(9, 42);

        $this->memberRepository->method('getList')->willReturnOnConsecutiveCalls(
            $this->members([]),                 // by invite_email
            $this->members([$activeByCustomer]) // by customer_id
        );
        $this->customerFor('cust@corp.test', 42);
        $this->memberFactory->expects(self::never())->method('create');
        $this->memberRepository->expects(self::never())->method('save');

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('already an active member');

        $this->subject->invite(7, 'cust@corp.test');
    }

    public function testAPendingDuplicateDoesNotHideAnActiveMatch(): void
    {
        // Two rows for the same address (an older pending invite stacked on main
        // plus the accepted one). The scan must see the active row, not stop at
        // the first pending one.
        $pending = $this->invitedMember('dup@corp.test', self::RECENT, 1);
        $pending->expects(self::never())->method('setStatus');
        $active = $this->activeMember(2);

        $this->memberRepository->method('getList')->willReturn($this->members([$pending, $active]));
        $this->noCustomerFor();
        $this->memberFactory->expects(self::never())->method('create');
        $this->memberRepository->expects(self::never())->method('save');

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('already an active member');

        $this->subject->invite(7, 'dup@corp.test');
    }

    public function testItReusesTheCustomerLinkedRowRatherThanAnEmailOnlyDuplicate(): void
    {
        // An email-only pending row and the customer's own (pending) row both
        // match. Reusing the customer-linked row means acceptance updates it in
        // place, instead of a second row colliding on (company, customer).
        $emailOnly = $this->invitedMember('reuse@corp.test', self::RECENT, 1);
        $emailOnly->expects(self::never())->method('setStatus');
        $customerLinked = $this->invitedMember('reuse@corp.test', self::RECENT, 2, 7);
        $customerLinked->method('setRoleCode')->willReturnSelf();
        $customerLinked->method('setInvitedAt')->willReturnSelf();
        $customerLinked->expects(self::once())->method('setStatus')->with(MemberStatus::INVITED)->willReturnSelf();

        $this->memberRepository->method('getList')->willReturnOnConsecutiveCalls(
            $this->members([$emailOnly]),      // by invite_email
            $this->members([$customerLinked])  // by customer_id
        );
        $this->customerFor('reuse@corp.test', 7);
        $this->memberFactory->expects(self::never())->method('create');
        $this->memberRepository->expects(self::once())->method('save')
            ->with($customerLinked)->willReturn($customerLinked);

        self::assertSame($customerLinked, $this->subject->invite(7, 'reuse@corp.test'));
    }

    public function testEachReissueAppliesAFreshNonceIndependentOfTheClock(): void
    {
        // Two resends of the same row — the clock is pinned, so invited_at does
        // not change, yet each issue must stamp a different nonce (which rotates
        // the signed link).
        $existing = $this->invitedMember('resend@corp.test');
        $existing->method('setRoleCode')->willReturnSelf();
        $existing->method('setStatus')->willReturnSelf();
        $existing->method('setInvitedAt')->willReturnSelf();

        $stamped = [];
        $existing->expects(self::exactly(2))->method('setInviteNonce')->willReturnCallback(
            function (?string $nonce) use (&$stamped, $existing): CompanyMemberInterface {
                $stamped[] = $nonce;
                return $existing;
            }
        );

        $this->memberRepository->method('getList')->willReturn($this->members([$existing]));
        $this->memberFactory->expects(self::never())->method('create');
        $this->memberRepository->expects(self::exactly(2))->method('save')->willReturn($existing);
        $this->noCustomerFor();

        $random = $this->createStub(Random::class);
        $random->method('getRandomString')->willReturnOnConsecutiveCalls('nonce-1', 'nonce-2');
        $subject = $this->newSubject($this->grantingLock(), $random);

        $subject->invite(7, 'resend@corp.test');
        $subject->invite(7, 'resend@corp.test');

        self::assertSame(['nonce-1', 'nonce-2'], $stamped, 'each reissue rotates the nonce');
    }

    public function testAnInFlightInviteForTheSameAddressIsRejectedWithoutTouchingTheRepository(): void
    {
        $lock = $this->createMock(LockManagerInterface::class);
        $lock->method('lock')->willReturn(false);
        $lock->expects(self::never())->method('unlock');
        $subject = $this->newSubject($lock, $this->fixedNonce());

        $this->customerRepository->expects(self::never())->method('get');
        $this->memberRepository->expects(self::never())->method('getList');
        $this->memberRepository->expects(self::never())->method('save');
        $this->memberFactory->expects(self::never())->method('create');

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('already being processed');

        $subject->invite(7, 'busy@corp.test');
    }

    public function testItAcquiresAndReleasesThePerAddressLockAroundTheWrite(): void
    {
        $lock = $this->createMock(LockManagerInterface::class);
        $lock->expects(self::once())->method('lock')->willReturn(true);
        $lock->expects(self::once())->method('unlock')->willReturn(true);
        $subject = $this->newSubject($lock, $this->fixedNonce());

        $this->memberRepository->method('getList')->willReturn($this->members([]));
        $this->noCustomerFor();
        $member = $this->invitedMember('locked@corp.test');
        $member->method('setCompanyId')->willReturnSelf();
        $member->method('setRoleCode')->willReturnSelf();
        $member->method('setStatus')->willReturnSelf();
        $member->expects(self::once())->method('setInvitedAt')->with(self::NOW)->willReturnSelf();
        $this->memberFactory->expects(self::once())->method('create')->willReturn($member);
        $this->memberRepository->expects(self::once())->method('save')->willReturn($member);

        $subject->invite(7, 'locked@corp.test');
    }

    public function testItActivatesTheMembershipWhenTheCustomerOwnsTheInvitedEmail(): void
    {
        // Invited address and customer address differ only in case — still a match.
        $member = $this->invitedMember('Alice@Corp.test');
        $member->expects(self::once())->method('setCustomerId')->with(42)->willReturnSelf();
        $member->expects(self::once())->method('setStatus')->with(MemberStatus::ACTIVE)->willReturnSelf();

        $this->memberRepository->method('get')->with(7)->willReturn($member);
        $this->tokenManager->method('verify')->willReturn(true);
        $this->customerRepository->expects(self::once())
            ->method('getById')->with(42)->willReturn($this->customer('alice@corp.test'));
        $this->memberRepository->expects(self::once())->method('save')->with($member)->willReturn($member);
        $this->memberFactory->expects(self::never())->method('create');

        self::assertSame($member, $this->subject->acceptInvite(7, 'valid-token', 42));
    }

    public function testItRejectsAcceptanceByACustomerWithADifferentEmail(): void
    {
        $member = $this->invitedMember('alice@corp.test');
        $member->expects(self::never())->method('setStatus');

        $this->memberRepository->method('get')->with(7)->willReturn($member);
        $this->tokenManager->method('verify')->willReturn(true);
        $this->customerRepository->expects(self::once())
            ->method('getById')->with(99)->willReturn($this->customer('mallory@evil.test'));
        $this->memberRepository->expects(self::never())->method('save');
        $this->memberFactory->expects(self::never())->method('create');

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('different email address');

        $this->subject->acceptInvite(7, 'valid-token', 99);
    }

    public function testAnInvalidTokenIsRejectedBeforeTheCustomerIsEverLoaded(): void
    {
        $member = $this->invitedMember('alice@corp.test');
        $member->expects(self::never())->method('setStatus');

        $this->memberRepository->method('get')->with(7)->willReturn($member);
        $this->tokenManager->method('verify')->willReturn(false);
        // The email check must never run — and must never leak the invited address — on a bad token.
        $this->customerRepository->expects(self::never())->method('getById');
        $this->memberRepository->expects(self::never())->method('save');
        $this->memberFactory->expects(self::never())->method('create');

        $this->expectException(LocalizedException::class);

        $this->subject->acceptInvite(7, 'bad-token', 42);
    }

    public function testAnExpiredInviteIsRejectedWithoutLoadingTheCustomer(): void
    {
        $member = $this->invitedMember('alice@corp.test', self::LONG_AGO);
        $member->expects(self::never())->method('setStatus');

        $this->memberRepository->method('get')->with(7)->willReturn($member);
        $this->tokenManager->method('verify')->willReturn(true);
        // A valid token on a stale link still loses, and the invited address stays hidden.
        $this->customerRepository->expects(self::never())->method('getById');
        $this->memberRepository->expects(self::never())->method('save');
        $this->memberFactory->expects(self::never())->method('create');

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('has expired');

        $this->subject->acceptInvite(7, 'valid-token', 42);
    }

    public function testExpiryIsSkippedWhenTheLifetimeIsZero(): void
    {
        $subject = $this->newSubject($this->grantingLock(), $this->fixedNonce(), 0);

        $member = $this->invitedMember('alice@corp.test', self::LONG_AGO);
        $member->method('setCustomerId')->willReturnSelf();
        $member->expects(self::once())->method('setStatus')->with(MemberStatus::ACTIVE)->willReturnSelf();

        $this->memberRepository->method('get')->with(7)->willReturn($member);
        $this->tokenManager->method('verify')->willReturn(true);
        $this->customerRepository->expects(self::once())
            ->method('getById')->with(42)->willReturn($this->customer('alice@corp.test'));
        $this->memberRepository->expects(self::once())->method('save')->with($member)->willReturn($member);
        $this->memberFactory->expects(self::never())->method('create');

        self::assertSame($member, $subject->acceptInvite(7, 'valid-token', 42));
    }

    private function newSubject(
        LockManagerInterface $lockManager,
        Random $random,
        int $lifetimeDays = 7
    ): CompanyMemberManagement {
        $date = $this->createStub(DateTime::class);
        $date->method('gmtDate')->willReturn(self::NOW);
        $date->method('gmtTimestamp')->willReturn(strtotime(self::NOW . ' UTC'));

        return new CompanyMemberManagement(
            $this->memberFactory,
            $this->memberRepository,
            $this->tokenManager,
            $date,
            $this->customerRepository,
            $this->searchCriteriaBuilder,
            $lockManager,
            $random,
            $lifetimeDays
        );
    }

    private function grantingLock(): LockManagerInterface&Stub
    {
        $lock = $this->createStub(LockManagerInterface::class);
        $lock->method('lock')->willReturn(true);
        $lock->method('unlock')->willReturn(true);

        return $lock;
    }

    private function fixedNonce(): Random&Stub
    {
        $random = $this->createStub(Random::class);
        $random->method('getRandomString')->willReturn(self::NONCE);

        return $random;
    }

    /**
     * invite() resolves the address to a customer by email; stub "no such
     * account" and assert it never falls back to a by-id load.
     */
    private function noCustomerFor(): void
    {
        $this->customerRepository->method('get')
            ->willThrowException(new NoSuchEntityException(__('No customer')));
        $this->customerRepository->expects(self::never())->method('getById');
    }

    private function customerFor(string $email, int $customerId): void
    {
        $this->customerRepository->method('get')->willReturn($this->customer($email, $customerId));
        $this->customerRepository->expects(self::never())->method('getById');
    }

    private function invitedMember(
        string $inviteEmail,
        string $invitedAt = self::RECENT,
        int $memberId = 1,
        ?int $customerId = null
    ): CompanyMemberInterface&MockObject {
        $member = $this->createMock(CompanyMemberInterface::class);
        $member->method('getMemberId')->willReturn($memberId);
        $member->method('getCustomerId')->willReturn($customerId);
        $member->method('getStatus')->willReturn(MemberStatus::INVITED);
        $member->method('getInviteEmail')->willReturn($inviteEmail);
        $member->method('getInvitedAt')->willReturn($invitedAt);
        $member->method('setInviteEmail')->willReturnSelf();
        $member->method('setInviteNonce')->willReturnSelf();

        return $member;
    }

    private function activeMember(int $memberId, ?int $customerId = null): CompanyMemberInterface&MockObject
    {
        $member = $this->createMock(CompanyMemberInterface::class);
        $member->method('getMemberId')->willReturn($memberId);
        $member->method('getCustomerId')->willReturn($customerId);
        $member->method('getStatus')->willReturn(MemberStatus::ACTIVE);
        $member->expects(self::never())->method('setStatus');

        return $member;
    }

    /**
     * @param array<int, CompanyMemberInterface> $items
     */
    private function members(array $items): SearchResultsInterface&Stub
    {
        $results = $this->createStub(SearchResultsInterface::class);
        $results->method('getItems')->willReturn($items);

        return $results;
    }

    private function customer(string $email, int $customerId = 1): CustomerInterface&Stub
    {
        $customer = $this->createStub(CustomerInterface::class);
        $customer->method('getEmail')->willReturn($email);
        $customer->method('getId')->willReturn($customerId);

        return $customer;
    }
}
