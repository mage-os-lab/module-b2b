<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BSalesGraphQl\Model\Resolver;

use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Magento\Quote\Api\Data\CartInterface;
use MageOS\B2BSales\Api\BuyingContextManagementInterface;
use MageOS\B2BSalesGraphQl\Model\BuyingContextFormatter;

/**
 * Resolves the `buying_context` field on Cart. The cart is reached through the
 * normal Cart query, which has already established ownership, so this only reads
 * the context the cart carries — no further authorization is needed here.
 */
class BuyingContext implements ResolverInterface
{
    public function __construct(
        private readonly BuyingContextManagementInterface $buyingContextManagement,
        private readonly BuyingContextFormatter $formatter
    ) {
    }

    /**
     * @param mixed $context
     * @param array<string, mixed>|null $value
     * @return array<string, mixed>
     * @throws GraphQlInputException
     */
    public function resolve(Field $field, $context, ResolveInfo $info, ?array $value = null, ?array $args = null)
    {
        if (!isset($value['model']) || !$value['model'] instanceof CartInterface) {
            throw new GraphQlInputException(__('"model" value should be specified'));
        }

        return $this->formatter->format(
            $this->buyingContextManagement->getContext($value['model'])
        );
    }
}
