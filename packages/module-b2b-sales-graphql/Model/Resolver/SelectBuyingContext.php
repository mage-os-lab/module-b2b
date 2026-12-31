<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BSalesGraphQl\Model\Resolver;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlAuthorizationException;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Exception\GraphQlNoSuchEntityException;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use MageOS\B2BSales\Api\BuyingContextManagementInterface;
use MageOS\B2BSalesGraphQl\Model\BuyingContextFormatter;

/**
 * Customer mutation that opens the cart for a buying option. The adapter is
 * thin: it enforces an authenticated customer and resolves the store, then asks
 * BuyingContextManagement for that option's cart (getCartForContext), which is
 * the single source of truth for which cart an option owns, for the membership,
 * unit and website rules, and for creating the cart when the customer has none.
 * There is no cart_id in: the client sends the option, and the service returns
 * the right cart (each option keeps its own — items never move between them).
 * The service's domain errors are translated to the matching GraphQL categories.
 */
class SelectBuyingContext implements ResolverInterface
{
    public function __construct(
        private readonly BuyingContextManagementInterface $buyingContextManagement,
        private readonly BuyingContextFormatter $formatter
    ) {
    }

    /**
     * @param mixed $context
     * @param array<string, mixed>|null $args
     * @return array<string, mixed>
     * @throws GraphQlAuthorizationException
     * @throws GraphQlInputException
     * @throws GraphQlNoSuchEntityException
     */
    public function resolve(Field $field, $context, ResolveInfo $info, ?array $value = null, ?array $args = null)
    {
        $customerId = $this->requireCustomer($context);

        $input = $args['input'] ?? [];
        $companyId = $this->nullableInt($input, 'company_id');
        $companyUnitId = $this->nullableInt($input, 'company_unit_id');

        $storeId = (int) $context->getExtensionAttributes()->getStore()->getId();

        try {
            $cart = $this->buyingContextManagement->getCartForContext(
                $customerId,
                $storeId,
                $companyId,
                $companyUnitId
            );
        } catch (NoSuchEntityException $e) {
            throw new GraphQlNoSuchEntityException(__($e->getMessage()), $e);
        } catch (LocalizedException $e) {
            // Not a member, the unit is not the company's or is closed, the
            // company is not approved or sells elsewhere — all "you may not buy
            // as that" conditions.
            throw new GraphQlInputException(__($e->getMessage()), $e);
        }

        return [
            'cart' => ['model' => $cart],
            'buying_context' => $this->formatter->format(
                $this->buyingContextManagement->getContext($cart)
            ),
        ];
    }

    /**
     * @param array<string, mixed> $input
     */
    private function nullableInt(array $input, string $key): ?int
    {
        return isset($input[$key]) && $input[$key] !== '' ? (int) $input[$key] : null;
    }

    /**
     * @param mixed $context
     * @throws GraphQlAuthorizationException
     */
    private function requireCustomer($context): int
    {
        $extension = $context->getExtensionAttributes();
        if ($extension === null || $extension->getIsCustomer() === false) {
            throw new GraphQlAuthorizationException(
                __('A buying context can only be selected by a logged-in customer.')
            );
        }

        return (int) $context->getUserId();
    }
}
