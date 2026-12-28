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
use Magento\QuoteGraphQl\Model\Cart\GetCartForUser;
use MageOS\B2BSales\Api\BuyingContextManagementInterface;
use MageOS\B2BSalesGraphQl\Model\BuyingContextFormatter;

/**
 * Customer mutation to switch a cart's buying context. The adapter is thin: it
 * enforces an authenticated customer and resolves the masked cart to one the
 * customer owns (GetCartForUser), then hands off to BuyingContextManagement,
 * which is the single source of truth for membership, unit and pricing rules.
 * Its domain errors are translated to the matching GraphQL error categories.
 */
class SetBuyingContext implements ResolverInterface
{
    public function __construct(
        private readonly GetCartForUser $getCartForUser,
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
        $cartId = (string) ($input['cart_id'] ?? '');
        if ($cartId === '') {
            throw new GraphQlInputException(__('Required parameter "cart_id" is missing.'));
        }

        $companyId = $this->nullableInt($input, 'company_id');
        $companyUnitId = $this->nullableInt($input, 'company_unit_id');

        $storeId = (int) $context->getExtensionAttributes()->getStore()->getId();
        $cart = $this->getCartForUser->execute($cartId, $customerId, $storeId);

        try {
            $buyingContext = $this->buyingContextManagement->setContext($cart, $companyId, $companyUnitId);
        } catch (NoSuchEntityException $e) {
            throw new GraphQlNoSuchEntityException(__($e->getMessage()), $e);
        } catch (LocalizedException $e) {
            // Not a member, the unit is not the company's, or a guest cart asked
            // to buy as a company — all "you may not buy as that" conditions.
            throw new GraphQlInputException(__($e->getMessage()), $e);
        }

        return [
            'cart' => ['model' => $cart],
            'buying_context' => $this->formatter->format($buyingContext),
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
                __('A buying context can only be set by a logged-in customer.')
            );
        }

        return (int) $context->getUserId();
    }
}
