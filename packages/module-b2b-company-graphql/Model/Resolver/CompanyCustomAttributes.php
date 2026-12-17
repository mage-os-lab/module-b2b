<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompanyGraphQl\Model\Resolver;

use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use MageOS\B2BCompany\Api\Data\CompanyInterface;
use MageOS\B2BCompany\Api\FieldVisibilityInterface;

/**
 * The company's custom (extension-attribute) fields, as a code/value list run
 * through FieldVisibility. This is where the tier map does work the schema alone
 * cannot: the field names are not in the SDL, so without default-deny filtering a
 * customer token would see every extension attribute. Only customer-readable ones
 * survive; admin-tier attributes (e.g. internal_rating) never reach the response.
 */
class CompanyCustomAttributes implements ResolverInterface
{
    /**
     * The extension attributes this adapter is willing to surface at all, mapped
     * to their getter. A field still only appears if its tier allows it — this
     * list just bounds what is considered.
     *
     * @var array<string, string>
     */
    private const ATTRIBUTES = [
        'po_reference' => 'getPoReference',
        'internal_rating' => 'getInternalRating',
    ];

    public function __construct(
        private readonly FieldVisibilityInterface $fieldVisibility
    ) {
    }

    /**
     * @param mixed $context
     * @param array<string, mixed>|null $value
     * @return array<int, array<string, string|null>>
     */
    public function resolve(Field $field, $context, ResolveInfo $info, ?array $value = null, ?array $args = null)
    {
        if (!isset($value['model']) || !$value['model'] instanceof CompanyInterface) {
            throw new GraphQlInputException(__('The company is not available to resolve its custom attributes.'));
        }

        $extension = $value['model']->getExtensionAttributes();

        $candidates = [];
        foreach (self::ATTRIBUTES as $code => $getter) {
            $attributeValue = $extension?->{$getter}();
            if ($attributeValue !== null) {
                $candidates[$code] = (string) $attributeValue;
            }
        }

        $visible = $this->fieldVisibility->filterReadable(
            'company',
            $candidates,
            FieldVisibilityInterface::AUDIENCE_CUSTOMER
        );

        $result = [];
        foreach ($visible as $code => $attributeValue) {
            $result[] = ['code' => $code, 'value' => $attributeValue];
        }

        return $result;
    }
}
