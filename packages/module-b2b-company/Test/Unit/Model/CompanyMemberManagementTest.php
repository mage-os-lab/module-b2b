<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Test\Unit\Model;

use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Api\Data\CustomerInterface;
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
 * Focused on acceptInvite()'s identity binding: a valid token is necessary but
 * not sufficient — the signed-in customer must own the invited email address.
 */
class CompanyMemberManagementTest extends TestCase
{
    private CompanyMemberRepositoryInterface&MockObject $memberRepository;
    private CustomerRepositoryInterface&MockObject $customerRepository;
    private InviteTokenManager&Stub $tokenManager;
    private CompanyMemberManagement $subject;

    protected function setUp(): void
    {
        $this->memberRepository = $this->createMock(CompanyMemberRepositoryInterface::class);
        $this->customerRepository = $this->createMock(CustomerRepositoryInterface::class);
        $this->tokenManager = $this->createStub(InviteTokenManager::class);

        $this->subject = new CompanyMemberManagement(
            $this->createStub(CompanyMemberInterfaceFactory::class),
            $this->memberRepository,
            $this->tokenManager,
            $this->createStub(DateTime::class),
            $this->customerRepository
        );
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

        $this->expectException(LocalizedException::class);

        $this->subject->acceptInvite(7, 'bad-token', 42);
    }

    private function invitedMember(string $inviteEmail): CompanyMemberInterface&MockObject
    {
        $member = $this->createMock(CompanyMemberInterface::class);
        $member->method('getStatus')->willReturn(MemberStatus::INVITED);
        $member->method('getInviteEmail')->willReturn($inviteEmail);

        return $member;
    }

    private function customer(string $email): CustomerInterface&Stub
    {
        $customer = $this->createStub(CustomerInterface::class);
        $customer->method('getEmail')->willReturn($email);

        return $customer;
    }
}
