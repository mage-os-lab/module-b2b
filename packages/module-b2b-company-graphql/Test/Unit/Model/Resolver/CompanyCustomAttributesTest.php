<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompanyGraphQl\Test\Unit\Model\Resolver;

use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Magento\GraphQl\Model\Query\ContextInterface;
use MageOS\B2BCompany\Api\Data\CompanyExtensionInterface;
use MageOS\B2BCompany\Api\Data\CompanyInterface;
use MageOS\B2BCompany\Api\FieldVisibilityInterface;
use MageOS\B2BCompany\Api\MemberPermissionResolverInterface;
use MageOS\B2BCompany\Model\FieldVisibility;
use MageOS\B2BCompanyGraphQl\Model\Resolver\CompanyCustomAttributes;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;

class CompanyCustomAttributesTest extends TestCase
{
    /**
     * @param array<string, mixed> $map
     */
    private function resolver(array $map, MemberPermissionResolverInterface $permissions): CompanyCustomAttributes
    {
        return new CompanyCustomAttributes(new FieldVisibility($map), $permissions);
    }

    public function testItExposesCustomerReadableAttributesAndHidesAdminOnes(): void
    {
        // po_reference is customer_read with no capability requirement, so the
        // permission resolver is not even consulted; internal_rating is admin.
        $resolver = $this->resolver(
            [
                'company' => [
                    'po_reference' => FieldVisibilityInterface::TIER_CUSTOMER_READ,
                    'internal_rating' => FieldVisibilityInterface::TIER_ADMIN,
                ],
            ],
            $this->permissions(grant: false)
        );

        $result = $resolver->resolve(
            $this->createStub(Field::class),
            $this->context(userId: 42),
            $this->createStub(ResolveInfo::class),
            ['model' => $this->companyWith(poReference: 'PO-1', internalRating: 'A')]
        );

        self::assertSame([['code' => 'po_reference', 'value' => 'PO-1']], $result);
    }

    public function testItHidesAReadableFieldWhoseCapabilityTheMemberLacks(): void
    {
        // po_reference is readable by tier but also requires manage_purchasing,
        // which this member does not hold -> it is dropped from the response.
        $resolver = $this->resolver($this->gatedMap(), $this->permissions(grant: false));

        $result = $resolver->resolve(
            $this->createStub(Field::class),
            $this->context(userId: 42),
            $this->createStub(ResolveInfo::class),
            ['model' => $this->companyWith(poReference: 'PO-1', internalRating: 'A')]
        );

        self::assertSame([], $result);
    }

    public function testItExposesAGatedFieldWhenTheMemberHasTheCapability(): void
    {
        $resolver = $this->resolver($this->gatedMap(), $this->permissions(grant: true));

        $result = $resolver->resolve(
            $this->createStub(Field::class),
            $this->context(userId: 42),
            $this->createStub(ResolveInfo::class),
            ['model' => $this->companyWith(poReference: 'PO-1', internalRating: 'A')]
        );

        self::assertSame([['code' => 'po_reference', 'value' => 'PO-1']], $result);
    }

    public function testItThrowsWhenTheCompanyModelIsMissing(): void
    {
        $this->expectException(GraphQlInputException::class);

        $this->resolver(['company' => []], $this->permissions(grant: true))->resolve(
            $this->createStub(Field::class),
            $this->context(userId: 42),
            $this->createStub(ResolveInfo::class),
            []
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function gatedMap(): array
    {
        return [
            'company' => [
                'po_reference' => [
                    'tier' => FieldVisibilityInterface::TIER_CUSTOMER_READ,
                    'permission' => 'manage_purchasing',
                ],
                'internal_rating' => FieldVisibilityInterface::TIER_ADMIN,
            ],
        ];
    }

    private function permissions(bool $grant): MemberPermissionResolverInterface&Stub
    {
        $permissions = $this->createStub(MemberPermissionResolverInterface::class);
        $permissions->method('isAllowed')->willReturn($grant);

        return $permissions;
    }

    private function context(int $userId): ContextInterface&Stub
    {
        $context = $this->createStub(ContextInterface::class);
        $context->method('getUserId')->willReturn($userId);

        return $context;
    }

    private function companyWith(string $poReference, string $internalRating): CompanyInterface&Stub
    {
        $extension = $this->createStub(CompanyExtensionInterface::class);
        $extension->method('getPoReference')->willReturn($poReference);
        $extension->method('getInternalRating')->willReturn($internalRating);

        $company = $this->createStub(CompanyInterface::class);
        $company->method('getExtensionAttributes')->willReturn($extension);
        $company->method('getEntityId')->willReturn(7);

        return $company;
    }
}
