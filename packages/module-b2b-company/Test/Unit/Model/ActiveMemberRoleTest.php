<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Test\Unit\Model;

use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Api\SearchResultsInterface;
use MageOS\B2BCompany\Api\CompanyMemberRepositoryInterface;
use MageOS\B2BCompany\Api\Data\CompanyMemberInterface;
use MageOS\B2BCompany\Model\ActiveMemberRole;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;

class ActiveMemberRoleTest extends TestCase
{
    private CompanyMemberRepositoryInterface&Stub $memberRepository;
    private ActiveMemberRole $resolver;

    protected function setUp(): void
    {
        $this->memberRepository = $this->createStub(CompanyMemberRepositoryInterface::class);

        $searchCriteriaBuilder = $this->createStub(SearchCriteriaBuilder::class);
        $searchCriteriaBuilder->method('addFilter')->willReturnSelf();
        $searchCriteriaBuilder->method('create')->willReturn($this->createStub(SearchCriteriaInterface::class));

        $this->resolver = new ActiveMemberRole($this->memberRepository, $searchCriteriaBuilder);
    }

    public function testItReturnsTheActiveMembersRoleCode(): void
    {
        $member = $this->createStub(CompanyMemberInterface::class);
        $member->method('getRoleCode')->willReturn('admin');
        $this->memberRepository->method('getList')->willReturn($this->results([$member]));

        self::assertSame('admin', $this->resolver->forCustomer(42, 7, null));
    }

    public function testItReturnsNullWhenThereIsNoActiveMembership(): void
    {
        $this->memberRepository->method('getList')->willReturn($this->results([]));

        self::assertNull($this->resolver->forCustomer(42, 7, null));
    }

    /**
     * @param array<int, CompanyMemberInterface> $items
     */
    private function results(array $items): SearchResultsInterface&Stub
    {
        $results = $this->createStub(SearchResultsInterface::class);
        $results->method('getItems')->willReturn($items);

        return $results;
    }
}
