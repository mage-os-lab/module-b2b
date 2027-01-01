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
 * Covers the membership lifecycle: invite() is idempotent per address and ages
 * its links out; acceptInvite()'s valid token is necessary but not sufficient —
 * the link must be unexpired and the signed-in customer must own the invited
 * address.
 */
class CompanyMemberManagementTest extends TestCase
{
    /** A fixed "now" so the expiry arithmetic is deterministic. */
    private const NOW = '2027-06-01 12:00:00';
    private const RECENT = '2027-06-01 09:00:00';       // 3 hours ago
    private const LONG_AGO = '2027-05-20 12:00:00';     // 12 days ago (> 7-day default)

    private CompanyMemberInterfaceFactory&MockObject $memberFactory;
    private CompanyMemberRepositoryInterface&MockObject $memberRepository;
    private CustomerRepositoryInterface&MockObject $customerRepository;
    private InviteTokenManager&Stub $tokenManager;
    private CompanyMemberManagement $subject;

    protected function setUp(): void
    {
        $this->memberFactory = $this->createMock(CompanyMemberInterfaceFactory::class);
        $this->memberRepository = $this->createMock(CompanyMemberRepositoryInterface::class);
        $this->customerRepository = $this->createMock(CustomerRepositoryInterface::class);
        $this->tokenManager = $this->createStub(InviteTokenManager::class);

        $date = $this->createStub(DateTime::class);
        $date->method('gmtDate')->willReturn(self::NOW);
        $date->method('gmtTimestamp')->willReturn(strtotime(self::NOW . ' UTC'));

        $searchCriteriaBuilder = $this->createStub(SearchCriteriaBuilder::class);
        $searchCriteriaBuilder->method('addFilter')->willReturnSelf();
        $searchCriteriaBuilder->method('create')->willReturn($this->createStub(SearchCriteriaInterface::class));

        $this->subject = new CompanyMemberManagement(
            $this->memberFactory,
            $this->memberRepository,
            $this->tokenManager,
            $date,
            $this->customerRepository,
            $searchCriteriaBuilder
        );
    }

    public function testInvitingANewAddressCreatesAPendingMembership(): void
    {
        $this->memberRepository->method('getList')->willReturn($this->members([]));

        $member = $this->createMock(CompanyMemberInterface::class);
        $member->method('setCompanyId')->willReturnSelf();
        $member->method('setInviteEmail')->willReturnSelf();
        $member->method('setRoleCode')->with('buyer')->willReturnSelf();
        $member->expects(self::once())->method('setStatus')->with(MemberStatus::INVITED)->willReturnSelf();
        $member->expects(self::once())->method('setInvitedAt')->with(self::NOW)->willReturnSelf();

        $this->memberFactory->expects(self::once())->method('create')->willReturn($member);
        $this->memberRepository->expects(self::once())->method('save')->with($member)->willReturn($member);
        $this->customerRepository->expects(self::never())->method('getById');

        self::assertSame($member, $this->subject->invite(7, 'new@corp.test'));
    }

    public function testReInvitingReusesTheExistingRowAndReissuesIt(): void
    {
        $existing = $this->invitedMember('pending@corp.test');
        $existing->expects(self::once())->method('setRoleCode')->with('admin')->willReturnSelf();
        $existing->expects(self::once())->method('setStatus')->with(MemberStatus::INVITED)->willReturnSelf();
        $existing->expects(self::once())->method('setInvitedAt')->with(self::NOW)->willReturnSelf();

        $this->memberRepository->method('getList')->willReturn($this->members([$existing]));
        // The row is reused, never a second one created.
        $this->memberFactory->expects(self::never())->method('create');
        $this->memberRepository->expects(self::once())->method('save')->with($existing)->willReturn($existing);
        $this->customerRepository->expects(self::never())->method('getById');

        self::assertSame($existing, $this->subject->invite(7, 'pending@corp.test', 'admin'));
    }

    public function testAnActiveMemberCannotBeReInvited(): void
    {
        $active = $this->createMock(CompanyMemberInterface::class);
        $active->method('getStatus')->willReturn(MemberStatus::ACTIVE);
        $active->expects(self::never())->method('setStatus');

        $this->memberRepository->method('getList')->willReturn($this->members([$active]));
        $this->memberFactory->expects(self::never())->method('create');
        $this->memberRepository->expects(self::never())->method('save');
        $this->customerRepository->expects(self::never())->method('getById');

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('already an active member');

        $this->subject->invite(7, 'joined@corp.test');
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
        $subject = new CompanyMemberManagement(
            $this->memberFactory,
            $this->memberRepository,
            $this->tokenManager,
            $this->fixedDate(),
            $this->customerRepository,
            $this->createStub(SearchCriteriaBuilder::class),
            0
        );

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

    private function invitedMember(string $inviteEmail, string $invitedAt = self::RECENT): CompanyMemberInterface&MockObject
    {
        $member = $this->createMock(CompanyMemberInterface::class);
        $member->method('getStatus')->willReturn(MemberStatus::INVITED);
        $member->method('getInviteEmail')->willReturn($inviteEmail);
        $member->method('getInvitedAt')->willReturn($invitedAt);

        return $member;
    }

    private function fixedDate(): DateTime&Stub
    {
        $date = $this->createStub(DateTime::class);
        $date->method('gmtDate')->willReturn(self::NOW);
        $date->method('gmtTimestamp')->willReturn(strtotime(self::NOW . ' UTC'));

        return $date;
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

    private function customer(string $email): CustomerInterface&Stub
    {
        $customer = $this->createStub(CustomerInterface::class);
        $customer->method('getEmail')->willReturn($email);

        return $customer;
    }
}
