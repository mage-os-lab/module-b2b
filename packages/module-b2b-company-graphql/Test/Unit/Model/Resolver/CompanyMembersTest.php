<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompanyGraphQl\Test\Unit\Model\Resolver;

use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Api\SearchResultsInterface;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use MageOS\B2BCompany\Api\CompanyMemberRepositoryInterface;
use MageOS\B2BCompany\Api\Data\CompanyMemberInterface;
use MageOS\B2BCompany\Api\FieldVisibilityInterface;
use MageOS\B2BCompany\Model\FieldVisibility;
use MageOS\B2BCompany\Model\MemberStatus;
use MageOS\B2BCompanyGraphQl\Model\Resolver\CompanyMembers;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;

class CompanyMembersTest extends TestCase
{
    private CompanyMemberRepositoryInterface&MockObject $memberRepository;
    private CompanyMembers $resolver;

    protected function setUp(): void
    {
        $this->memberRepository = $this->createMock(CompanyMemberRepositoryInterface::class);

        $searchCriteriaBuilder = $this->createStub(SearchCriteriaBuilder::class);
        $searchCriteriaBuilder->method('addFilter')->willReturnSelf();
        $searchCriteriaBuilder->method('create')->willReturn($this->createStub(SearchCriteriaInterface::class));

        $fieldVisibility = new FieldVisibility([
            'company_member' => [
                'email' => FieldVisibilityInterface::TIER_CUSTOMER_READ,
                'role' => FieldVisibilityInterface::TIER_CUSTOMER_READ,
                'status' => FieldVisibilityInterface::TIER_CUSTOMER_READ,
                'job_title' => FieldVisibilityInterface::TIER_CUSTOMER_READ,
            ],
        ]);

        $this->resolver = new CompanyMembers($this->memberRepository, $searchCriteriaBuilder, $fieldVisibility);
    }

    public function testItThrowsWhenTheParentCompanyIsMissing(): void
    {
        $this->memberRepository->expects(self::never())->method('getList');

        $this->expectException(GraphQlInputException::class);

        // No 'model_id' in the parent value — the resolver must refuse rather than
        // silently listing every member of company 0.
        $this->resolver->resolve($this->createStub(Field::class), null, $this->createStub(ResolveInfo::class), []);
    }

    public function testItMapsMembersAndRendersTheStatusAsALabel(): void
    {
        $member = $this->createStub(CompanyMemberInterface::class);
        $member->method('getMemberId')->willReturn(5);
        $member->method('getInviteEmail')->willReturn('buyer@acme.test');
        $member->method('getRoleCode')->willReturn('buyer');
        $member->method('getStatus')->willReturn(MemberStatus::ACTIVE);
        $member->method('getJobTitle')->willReturn('Purchaser');

        $results = $this->createStub(SearchResultsInterface::class);
        $results->method('getItems')->willReturn([$member]);
        $this->memberRepository->expects(self::once())->method('getList')->willReturn($results);

        $out = $this->resolver->resolve(
            $this->createStub(Field::class),
            null,
            $this->createStub(ResolveInfo::class),
            ['model_id' => 7]
        );

        self::assertSame(
            [[
                'id' => 5,
                'email' => 'buyer@acme.test',
                'role' => 'buyer',
                'status' => 'Active',
                'job_title' => 'Purchaser',
            ]],
            $out
        );
    }
}
