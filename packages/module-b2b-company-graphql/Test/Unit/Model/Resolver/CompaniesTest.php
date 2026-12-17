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
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlAuthorizationException;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Magento\GraphQl\Model\Query\ContextExtensionInterface;
use Magento\GraphQl\Model\Query\ContextInterface;
use MageOS\B2BCompany\Api\CompanyMemberRepositoryInterface;
use MageOS\B2BCompany\Api\CompanyRepositoryInterface;
use MageOS\B2BCompany\Api\Data\CompanyInterface;
use MageOS\B2BCompany\Api\Data\CompanyMemberInterface;
use MageOS\B2BCompany\Api\FieldVisibilityInterface;
use MageOS\B2BCompany\Model\FieldVisibility;
use MageOS\B2BCompanyGraphQl\Model\CompanyValueFormatter;
use MageOS\B2BCompanyGraphQl\Model\Resolver\Companies;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;

class CompaniesTest extends TestCase
{
    private CompanyMemberRepositoryInterface&MockObject $memberRepository;
    private CompanyRepositoryInterface&MockObject $companyRepository;
    private Companies $resolver;

    protected function setUp(): void
    {
        $this->memberRepository = $this->createMock(CompanyMemberRepositoryInterface::class);
        $this->companyRepository = $this->createMock(CompanyRepositoryInterface::class);

        // Default: both exposed fields are customer-readable.
        $this->resolver = $this->makeResolver(new FieldVisibility([
            'company' => [
                'name' => FieldVisibilityInterface::TIER_CUSTOMER_READ,
                'email' => FieldVisibilityInterface::TIER_CUSTOMER_READ,
            ],
        ]));
    }

    private function makeResolver(FieldVisibility $fieldVisibility): Companies
    {
        $searchCriteriaBuilder = $this->createStub(SearchCriteriaBuilder::class);
        $searchCriteriaBuilder->method('addFilter')->willReturnSelf();
        $searchCriteriaBuilder->method('create')->willReturn($this->createStub(SearchCriteriaInterface::class));

        return new Companies(
            $this->memberRepository,
            $this->companyRepository,
            $searchCriteriaBuilder,
            new CompanyValueFormatter($fieldVisibility)
        );
    }

    public function testItRejectsAGuest(): void
    {
        $this->memberRepository->expects(self::never())->method('getList');
        $this->companyRepository->expects(self::never())->method('get');

        $this->expectException(GraphQlAuthorizationException::class);

        $this->resolver->resolve(
            $this->createStub(Field::class),
            $this->context(isCustomer: false, userId: 0),
            $this->createStub(ResolveInfo::class)
        );
    }

    public function testItReturnsOnlyTheCustomersCompaniesDedupedWithCustomerSafeFields(): void
    {
        // Two memberships in company 7 (must be de-duplicated) plus one in company 9.
        $this->memberRepository->expects(self::once())->method('getList')->willReturn(
            $this->searchResults([$this->member(7), $this->member(7), $this->member(9)])
        );
        // get() is called once per *unique* company, not once per membership.
        $this->companyRepository->expects(self::exactly(2))
            ->method('get')
            ->willReturnCallback(fn (int $id): CompanyInterface => $this->company($id));

        $result = $this->resolver->resolve(
            $this->createStub(Field::class),
            $this->context(isCustomer: true, userId: 42),
            $this->createStub(ResolveInfo::class)
        );

        // Drop the internal `model` key (the loaded entity, carried for child resolvers).
        $withoutModel = array_map(static function (array $company): array {
            unset($company['model']);
            return $company;
        }, $result);

        self::assertSame(
            [
                ['id' => 7, 'model_id' => 7, 'name' => 'Company 7', 'email' => 'c7@example.test'],
                ['id' => 9, 'model_id' => 9, 'name' => 'Company 9', 'email' => 'c9@example.test'],
            ],
            $withoutModel
        );
    }

    public function testItStripsFieldsThatAreNotCustomerReadable(): void
    {
        // Only `name` is customer-readable; `email` is undeclared, so default-deny
        // drops it from the response even though the resolver builds it. This is
        // the enforcement the schema alone cannot give for dynamic fields.
        $resolver = $this->makeResolver(new FieldVisibility([
            'company' => ['name' => FieldVisibilityInterface::TIER_CUSTOMER_READ],
        ]));

        $this->memberRepository->expects(self::once())->method('getList')->willReturn(
            $this->searchResults([$this->member(7)])
        );
        $this->companyRepository->expects(self::once())->method('get')->willReturn($this->company(7));

        $result = $resolver->resolve(
            $this->createStub(Field::class),
            $this->context(isCustomer: true, userId: 42),
            $this->createStub(ResolveInfo::class)
        );

        $first = $result[0];
        unset($first['model']);
        self::assertSame(['id' => 7, 'model_id' => 7, 'name' => 'Company 7'], $first);
        self::assertArrayNotHasKey('email', $first);
    }

    public function testItSkipsAMembershipWhoseCompanyNoLongerExists(): void
    {
        $this->memberRepository->expects(self::once())->method('getList')->willReturn(
            $this->searchResults([$this->member(7), $this->member(9)])
        );
        $this->companyRepository->expects(self::exactly(2))->method('get')->willReturnCallback(function (int $id): CompanyInterface {
            if ($id === 9) {
                throw new NoSuchEntityException(__('gone'));
            }
            return $this->company($id);
        });

        $result = $this->resolver->resolve(
            $this->createStub(Field::class),
            $this->context(isCustomer: true, userId: 42),
            $this->createStub(ResolveInfo::class)
        );

        self::assertCount(1, $result);
        self::assertSame(7, $result[0]['id']);
    }

    private function context(bool $isCustomer, int $userId): ContextInterface&Stub
    {
        $extension = $this->createStub(ContextExtensionInterface::class);
        $extension->method('getIsCustomer')->willReturn($isCustomer);

        $context = $this->createStub(ContextInterface::class);
        $context->method('getExtensionAttributes')->willReturn($extension);
        $context->method('getUserId')->willReturn($userId);

        return $context;
    }

    private function member(int $companyId): CompanyMemberInterface&Stub
    {
        $member = $this->createStub(CompanyMemberInterface::class);
        $member->method('getCompanyId')->willReturn($companyId);

        return $member;
    }

    private function company(int $id): CompanyInterface&Stub
    {
        $company = $this->createStub(CompanyInterface::class);
        $company->method('getEntityId')->willReturn($id);
        $company->method('getName')->willReturn("Company $id");
        $company->method('getEmail')->willReturn("c$id@example.test");

        return $company;
    }

    /**
     * @param array<int, CompanyMemberInterface> $items
     */
    private function searchResults(array $items): SearchResultsInterface&Stub
    {
        $results = $this->createStub(SearchResultsInterface::class);
        $results->method('getItems')->willReturn($items);

        return $results;
    }
}
