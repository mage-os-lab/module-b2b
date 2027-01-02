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
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Lock\LockManagerInterface;
use Magento\Framework\Math\Random;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Magento\Store\Api\Data\WebsiteInterface;
use Magento\Store\Model\StoreManagerInterface;
use MageOS\B2BCompany\Api\CompanyRepositoryInterface;
use MageOS\B2BCompany\Api\CompanyMemberRepositoryInterface;
use MageOS\B2BCompany\Api\Data\CompanyInterface;
use MageOS\B2BCompany\Api\Data\CompanyMemberInterface;
use MageOS\B2BCompany\Api\Data\CompanyMemberInterfaceFactory;
use MageOS\B2BCompany\Model\CompanyMemberManagement;
use MageOS\B2BCompany\Model\Invite\InviteTokenManager;
use MageOS\B2BCompany\Model\MemberStatus;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;

/**
 * Covers the membership lifecycle. invite() decides "already a member" from the
 * customer account that currently owns the address (resolved on the company's
 * website), not from a stored invite_email snapshot; reuses one row per address
 * under a per-address lock; refuses to run inside a caller's transaction (where
 * the lock could not cover the commit); and rotates the link on every issue.
 * acceptInvite()'s valid token is necessary but not sufficient — the link must be
 * unexpired and the signed-in customer must own the invited address.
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

        $this->subject = $this->newSubject();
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

    public function testReInvitingAPendingAddressReusesItsRow(): void
    {
        $existing = $this->pendingMember('pending@corp.test');
        $existing->expects(self::once())->method('setRoleCode')->with('admin')->willReturnSelf();
        $existing->expects(self::once())->method('setStatus')->with(MemberStatus::INVITED)->willReturnSelf();
        $existing->expects(self::once())->method('setInvitedAt')->with(self::NOW)->willReturnSelf();

        $this->memberRepository->method('getList')->willReturn($this->members([$existing]));
        $this->noCustomerFor();
        $this->memberFactory->expects(self::never())->method('create');
        $this->memberRepository->expects(self::once())->method('save')->with($existing)->willReturn($existing);

        self::assertSame($existing, $this->subject->invite(7, 'pending@corp.test', 'admin'));
    }

    public function testTheAddressOwnerBeingAnActiveMemberIsRefused(): void
    {
        $this->customerFor('joined@corp.test', 42);
        $this->memberRepository->method('getList')->willReturn($this->members([$this->activeMember(1, 42)]));
        $this->memberFactory->expects(self::never())->method('create');
        $this->memberRepository->expects(self::never())->method('save');

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('already an active member');

        $this->subject->invite(7, 'joined@corp.test');
    }

    public function testActiveMembershipIsResolvedOnTheCompanyWebsiteNotByInviteEmail(): void
    {
        // Issue 1a: per-website customer accounts. The active member is linked only
        // by customer id (no invite_email), so it must be found by resolving the
        // address on the company's own website — not by an invite_email match.
        $this->customerRepository->expects(self::once())
            ->method('get')->with('cust@corp.test', 2)->willReturn($this->customer('cust@corp.test', 99));
        $this->customerRepository->expects(self::never())->method('getById');
        $this->memberRepository->method('getList')->willReturn($this->members([$this->activeMember(5, 99)]));
        $this->memberRepository->expects(self::never())->method('save');
        $this->memberFactory->expects(self::never())->method('create');

        $subject = $this->newSubject(websiteId: 2);

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('already an active member');

        $subject->invite(7, 'cust@corp.test');
    }

    public function testAStaleInviteEmailDoesNotBlockTheNewOwnerOfThatAddress(): void
    {
        // Issue 1b: member A joined as this address, then changed their account
        // email — the row keeps the address as a stale invite_email. The address
        // now belongs to customer B (no membership). Inviting it must create a new
        // row for B, not match A's (active) row by its stale invite_email.
        $staleActive = $this->activeMember(1, 7);            // A's row, customer 7
        $this->customerFor('recycled@corp.test', 99);        // B owns the address now
        $this->memberRepository->method('getList')->willReturnOnConsecutiveCalls(
            $this->members([]),              // by customer_id 99 — B has no row
            $this->members([$staleActive])   // by invite_email — A's stale row
        );

        $newRow = $this->createMock(CompanyMemberInterface::class);
        $newRow->method('setCompanyId')->willReturnSelf();
        $newRow->method('setInviteEmail')->willReturnSelf();
        $newRow->method('setRoleCode')->willReturnSelf();
        $newRow->expects(self::once())->method('setStatus')->with(MemberStatus::INVITED)->willReturnSelf();
        $newRow->method('setInvitedAt')->willReturnSelf();
        $newRow->method('setInviteNonce')->willReturnSelf();
        $this->memberFactory->expects(self::once())->method('create')->willReturn($newRow);
        $this->memberRepository->expects(self::once())->method('save')->with($newRow)->willReturn($newRow);

        self::assertSame($newRow, $this->subject->invite(7, 'recycled@corp.test'));
    }

    public function testReInvitingADisabledMemberReusesTheirOwnRow(): void
    {
        $disabled = $this->createMock(CompanyMemberInterface::class);
        $disabled->method('getStatus')->willReturn(MemberStatus::DISABLED);
        $disabled->method('getCustomerId')->willReturn(7);
        $disabled->expects(self::once())->method('setInviteEmail')->with('back@corp.test')->willReturnSelf();
        $disabled->expects(self::once())->method('setStatus')->with(MemberStatus::INVITED)->willReturnSelf();
        $disabled->method('setRoleCode')->willReturnSelf();
        $disabled->method('setInvitedAt')->willReturnSelf();
        $disabled->method('setInviteNonce')->willReturnSelf();

        $this->customerFor('back@corp.test', 7);
        $this->memberRepository->method('getList')->willReturn($this->members([$disabled]));
        $this->memberFactory->expects(self::never())->method('create');
        $this->memberRepository->expects(self::once())->method('save')->with($disabled)->willReturn($disabled);

        self::assertSame($disabled, $this->subject->invite(7, 'back@corp.test'));
    }

    public function testAnAllWebsitesCompanyResolvesTheAddressOnEveryWebsite(): void
    {
        // A company with no website id ("All Websites") must find a website-scoped
        // active member whose account lives on website 2 — not only on the default
        // website — or the invite is allowed and acceptance later collides on
        // (company, customer).
        $this->customerRepository->expects(self::exactly(2))->method('get')
            ->willReturnCallback(function (string $email, ?int $websiteId): CustomerInterface {
                self::assertSame('scoped@corp.test', $email);
                if ($websiteId === 2) {
                    return $this->customer('scoped@corp.test', 99);
                }
                throw new NoSuchEntityException(__('No customer on website %1', (int) $websiteId));
            });
        $this->customerRepository->expects(self::never())->method('getById');
        $this->memberRepository->method('getList')->willReturn($this->members([$this->activeMember(5, 99)]));
        $this->memberRepository->expects(self::never())->method('save');
        $this->memberFactory->expects(self::never())->method('create');

        $subject = $this->newSubject(websiteId: null, websiteIds: [1, 2]);

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('already an active member');

        $subject->invite(7, 'scoped@corp.test');
    }

    public function testADisabledPendingInviteIsReusedOnReInvite(): void
    {
        // A pending invite an admin disabled before acceptance (status DISABLED,
        // no linked customer) is reopened on re-invite, not left behind as a
        // duplicate alongside a fresh row.
        $disabledInvite = $this->createMock(CompanyMemberInterface::class);
        $disabledInvite->method('getStatus')->willReturn(MemberStatus::DISABLED);
        $disabledInvite->method('getCustomerId')->willReturn(null);
        $disabledInvite->method('getInviteEmail')->willReturn('paused@corp.test');
        $disabledInvite->method('setInviteEmail')->willReturnSelf();
        $disabledInvite->method('setRoleCode')->willReturnSelf();
        $disabledInvite->expects(self::once())->method('setStatus')->with(MemberStatus::INVITED)->willReturnSelf();
        $disabledInvite->expects(self::once())->method('setInvitedAt')->with(self::NOW)->willReturnSelf();
        $disabledInvite->method('setInviteNonce')->willReturnSelf();

        $this->noCustomerFor();
        $this->memberRepository->method('getList')->willReturn($this->members([$disabledInvite]));
        $this->memberFactory->expects(self::never())->method('create');
        $this->memberRepository->expects(self::once())->method('save')->with($disabledInvite)->willReturn($disabledInvite);

        self::assertSame($disabledInvite, $this->subject->invite(7, 'paused@corp.test'));
    }

    public function testEachReissueAppliesAFreshNonceIndependentOfTheClock(): void
    {
        // The clock is pinned, so invited_at does not change between two resends,
        // yet each issue must stamp a different nonce (which rotates the link).
        $existing = $this->pendingMember('resend@corp.test');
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
        $subject = $this->newSubject(random: $random);

        $subject->invite(7, 'resend@corp.test');
        $subject->invite(7, 'resend@corp.test');

        self::assertSame(['nonce-1', 'nonce-2'], $stamped, 'each reissue rotates the nonce');
    }

    public function testAnInvitationInsideAnOpenTransactionIsRejected(): void
    {
        // Issue 2: the per-address lock is released when invite() returns, but a
        // caller's outer transaction would not commit the row until later — so a
        // second caller could still insert. Refuse to run nested in a transaction.
        $companyRepository = $this->createMock(CompanyRepositoryInterface::class);
        $companyRepository->expects(self::never())->method('get');
        $lock = $this->createMock(LockManagerInterface::class);
        $lock->expects(self::never())->method('lock');
        $subject = $this->newSubject(txLevel: 1, companyRepository: $companyRepository, lock: $lock);

        $this->customerRepository->expects(self::never())->method('get');
        $this->memberFactory->expects(self::never())->method('create');
        $this->memberRepository->expects(self::never())->method('save');

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('inside a database transaction');

        $subject->invite(7, 'nested@corp.test');
    }

    public function testAnInFlightInviteForTheSameAddressIsRejected(): void
    {
        $lock = $this->createMock(LockManagerInterface::class);
        $lock->method('lock')->willReturn(false);
        $lock->expects(self::never())->method('unlock');
        $subject = $this->newSubject(lock: $lock);

        $this->customerRepository->expects(self::never())->method('get');
        $this->memberFactory->expects(self::never())->method('create');
        $this->memberRepository->expects(self::never())->method('getList');
        $this->memberRepository->expects(self::never())->method('save');

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('already being processed');

        $subject->invite(7, 'busy@corp.test');
    }

    public function testItAcquiresAndReleasesThePerAddressLockAroundTheWrite(): void
    {
        $lock = $this->createMock(LockManagerInterface::class);
        $lock->expects(self::once())->method('lock')->willReturn(true);
        $lock->expects(self::once())->method('unlock')->willReturn(true);
        $subject = $this->newSubject(lock: $lock);

        $this->memberRepository->method('getList')->willReturn($this->members([]));
        $this->noCustomerFor();
        $member = $this->pendingMember('locked@corp.test');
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
        $member = $this->pendingMember('Alice@Corp.test');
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
        $member = $this->pendingMember('alice@corp.test');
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
        $member = $this->pendingMember('alice@corp.test');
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
        $member = $this->pendingMember('alice@corp.test', self::LONG_AGO);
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
        $subject = $this->newSubject(lifetimeDays: 0);

        $member = $this->pendingMember('alice@corp.test', self::LONG_AGO);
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

    /**
     * @param int[] $websiteIds websites the StoreManager reports (used only when
     *        $websiteId is null, i.e. an "All Websites" company)
     */
    private function newSubject(
        ?LockManagerInterface $lock = null,
        ?Random $random = null,
        int $lifetimeDays = 7,
        ?int $websiteId = 1,
        int $txLevel = 0,
        array $websiteIds = [1],
        ?CompanyRepositoryInterface $companyRepository = null,
        ?ResourceConnection $resourceConnection = null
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
            $lock ?? $this->grantingLock(),
            $random ?? $this->fixedNonce(),
            $companyRepository ?? $this->companyOnWebsite($websiteId),
            $resourceConnection ?? $this->connectionAtTransactionLevel($txLevel),
            $this->storeManagerWith($websiteIds),
            $lifetimeDays
        );
    }

    private function storeManagerWith(array $websiteIds): StoreManagerInterface&Stub
    {
        $websites = [];
        foreach ($websiteIds as $id) {
            $website = $this->createStub(WebsiteInterface::class);
            $website->method('getId')->willReturn((string) $id);
            $websites[$id] = $website;
        }
        $storeManager = $this->createStub(StoreManagerInterface::class);
        $storeManager->method('getWebsites')->willReturn($websites);

        return $storeManager;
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

    private function companyOnWebsite(?int $websiteId): CompanyRepositoryInterface&Stub
    {
        $company = $this->createStub(CompanyInterface::class);
        $company->method('getWebsiteId')->willReturn($websiteId);
        $repository = $this->createStub(CompanyRepositoryInterface::class);
        $repository->method('get')->willReturn($company);

        return $repository;
    }

    private function connectionAtTransactionLevel(int $level): ResourceConnection&Stub
    {
        $adapter = $this->createStub(AdapterInterface::class);
        $adapter->method('getTransactionLevel')->willReturn($level);
        $resource = $this->createStub(ResourceConnection::class);
        $resource->method('getConnection')->willReturn($adapter);

        return $resource;
    }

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

    private function pendingMember(
        string $inviteEmail,
        string $invitedAt = self::RECENT
    ): CompanyMemberInterface&MockObject {
        $member = $this->createMock(CompanyMemberInterface::class);
        $member->method('getStatus')->willReturn(MemberStatus::INVITED);
        $member->method('getCustomerId')->willReturn(null);
        $member->method('getInviteEmail')->willReturn($inviteEmail);
        $member->method('getInvitedAt')->willReturn($invitedAt);
        $member->method('setInviteEmail')->willReturnSelf();
        $member->method('setInviteNonce')->willReturnSelf();

        return $member;
    }

    private function activeMember(int $memberId, int $customerId): CompanyMemberInterface&MockObject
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
