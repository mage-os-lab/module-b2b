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
use Magento\Framework\GraphQl\Exception\GraphQlAuthorizationException;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Magento\GraphQl\Model\Query\ContextExtensionInterface;
use Magento\GraphQl\Model\Query\ContextInterface;
use MageOS\B2BCompany\Api\CompanyMemberRepositoryInterface;
use MageOS\B2BCompany\Api\CompanyRepositoryInterface;
use MageOS\B2BCompany\Api\Data\CompanyExtensionInterface;
use MageOS\B2BCompany\Api\Data\CompanyInterface;
use MageOS\B2BCompany\Api\FieldVisibilityInterface;
use MageOS\B2BCompany\Model\FieldVisibility;
use MageOS\B2BCompanyGraphQl\Model\CompanyValueFormatter;
use MageOS\B2BCompanyGraphQl\Model\CustomAttributeWriter;
use MageOS\B2BCompanyGraphQl\Model\Resolver\SetCompanyCustomAttribute;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;

class SetCompanyCustomAttributeTest extends TestCase
{
    private CompanyRepositoryInterface&MockObject $companyRepository;
    private CompanyMemberRepositoryInterface&MockObject $memberRepository;
    private CustomAttributeWriter&MockObject $attributeWriter;
    private SetCompanyCustomAttribute $resolver;

    protected function setUp(): void
    {
        $this->companyRepository = $this->createMock(CompanyRepositoryInterface::class);
        $this->memberRepository = $this->createMock(CompanyMemberRepositoryInterface::class);
        $this->attributeWriter = $this->createMock(CustomAttributeWriter::class);

        $searchCriteriaBuilder = $this->createStub(SearchCriteriaBuilder::class);
        $searchCriteriaBuilder->method('addFilter')->willReturnSelf();
        $searchCriteriaBuilder->method('create')->willReturn($this->createStub(SearchCriteriaInterface::class));

        // name/email are customer_read (as the core map declares), so the
        // mutation's response — built by the same formatter as the read path —
        // carries them; po_reference is writable, internal_rating is admin.
        $fieldVisibility = new FieldVisibility([
            'company' => [
                'name' => FieldVisibilityInterface::TIER_CUSTOMER_READ,
                'email' => FieldVisibilityInterface::TIER_CUSTOMER_READ,
                'po_reference' => FieldVisibilityInterface::TIER_CUSTOMER_WRITE,
                'internal_rating' => FieldVisibilityInterface::TIER_ADMIN,
            ],
        ]);

        $this->resolver = new SetCompanyCustomAttribute(
            $this->companyRepository,
            $this->memberRepository,
            $searchCriteriaBuilder,
            $fieldVisibility,
            $this->attributeWriter,
            new CompanyValueFormatter($fieldVisibility)
        );
    }

    public function testAMemberCanWriteACustomerWritableAttribute(): void
    {
        $this->memberRepository->expects(self::once())->method('getList')->willReturn($this->members(1));

        $extension = $this->createMock(CompanyExtensionInterface::class);
        $extension->expects(self::once())->method('setPoReference')->with('PO-NEW');

        $company = $this->createStub(CompanyInterface::class);
        $company->method('getExtensionAttributes')->willReturn($extension);
        $company->method('getEntityId')->willReturn(7);
        $company->method('getName')->willReturn('Acme');
        $company->method('getEmail')->willReturn('acme@example.test');

        $this->companyRepository->expects(self::once())->method('get')->with(7)->willReturn($company);
        // Surgical single-column write, not a whole-entity save.
        $this->companyRepository->expects(self::never())->method('save');
        $this->attributeWriter->expects(self::once())->method('write')->with(7, 'po_reference', 'PO-NEW');

        $result = $this->resolver->resolve(
            $this->createStub(Field::class),
            $this->context(isCustomer: true, userId: 42),
            $this->createStub(ResolveInfo::class),
            null,
            ['input' => ['company_id' => 7, 'code' => 'po_reference', 'value' => 'PO-NEW']]
        );

        self::assertSame(7, $result['id']);
        // name/email come back through the same visibility filter as the read path.
        self::assertSame('Acme', $result['name']);
        self::assertSame('acme@example.test', $result['email']);
        self::assertSame($company, $result['model']);
    }

    public function testAnAdminTierAttributeIsRejectedForACustomer(): void
    {
        $this->memberRepository->expects(self::once())->method('getList')->willReturn($this->members(1));
        // Rejected on the write tier, before any load or write.
        $this->companyRepository->expects(self::never())->method('get');
        $this->attributeWriter->expects(self::never())->method('write');

        $this->expectException(GraphQlAuthorizationException::class);
        $this->expectExceptionMessage('cannot be written');

        $this->resolver->resolve(
            $this->createStub(Field::class),
            $this->context(isCustomer: true, userId: 42),
            $this->createStub(ResolveInfo::class),
            null,
            ['input' => ['company_id' => 7, 'code' => 'internal_rating', 'value' => 'Z']]
        );
    }

    public function testANonMemberIsRejected(): void
    {
        $this->memberRepository->expects(self::once())->method('getList')->willReturn($this->members(0));
        $this->companyRepository->expects(self::never())->method('get');
        $this->attributeWriter->expects(self::never())->method('write');

        $this->expectException(GraphQlAuthorizationException::class);
        $this->expectExceptionMessage('not a member');

        $this->resolver->resolve(
            $this->createStub(Field::class),
            $this->context(isCustomer: true, userId: 42),
            $this->createStub(ResolveInfo::class),
            null,
            ['input' => ['company_id' => 7, 'code' => 'po_reference', 'value' => 'PO-NEW']]
        );
    }

    public function testAGuestIsRejectedBeforeAnythingIsQueried(): void
    {
        $this->memberRepository->expects(self::never())->method('getList');
        $this->companyRepository->expects(self::never())->method('get');
        $this->attributeWriter->expects(self::never())->method('write');

        $this->expectException(GraphQlAuthorizationException::class);

        $this->resolver->resolve(
            $this->createStub(Field::class),
            $this->context(isCustomer: false, userId: 0),
            $this->createStub(ResolveInfo::class),
            null,
            ['input' => ['company_id' => 7, 'code' => 'po_reference', 'value' => 'PO-NEW']]
        );
    }

    public function testAnUnknownAttributeCodeIsRejected(): void
    {
        $this->memberRepository->expects(self::never())->method('getList');
        $this->companyRepository->expects(self::never())->method('get');
        $this->attributeWriter->expects(self::never())->method('write');

        $this->expectException(GraphQlInputException::class);

        $this->resolver->resolve(
            $this->createStub(Field::class),
            $this->context(isCustomer: true, userId: 42),
            $this->createStub(ResolveInfo::class),
            null,
            ['input' => ['company_id' => 7, 'code' => 'nope', 'value' => 'x']]
        );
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

    private function members(int $total): SearchResultsInterface&Stub
    {
        $results = $this->createStub(SearchResultsInterface::class);
        $results->method('getTotalCount')->willReturn($total);

        return $results;
    }
}
