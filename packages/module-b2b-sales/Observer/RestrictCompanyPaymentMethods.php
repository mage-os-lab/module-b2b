<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BSales\Observer;

use Magento\Framework\DataObject;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Payment\Model\MethodInterface;
use Magento\Quote\Model\Quote;
use MageOS\B2BCompany\Api\CompanyPaymentMethodManagementInterface;

/**
 * Restricts checkout to a company's permitted payment methods.
 *
 * On a cart bought as a company (it carries a company_id), a payment method is
 * disabled unless its code is in the company's allow-list. A company with no
 * allow-list configured is not restricted — every method stays available — so
 * enabling the suite never silently blocks checkout; a company opts in by
 * listing methods. Personal (B2C) carts are never touched.
 *
 * Hooks `payment_method_is_active`, the same gate the storefront, REST and the
 * GraphQL `cart.available_payment_methods` field all consult, so the one rule
 * covers every surface.
 */
class RestrictCompanyPaymentMethods implements ObserverInterface
{
    /**
     * Allow-lists resolved this request, keyed by "companyId:unitId" — the event
     * fires once per method, so a checkout would otherwise re-query for each.
     *
     * @var array<string, string[]>
     */
    private array $allowed = [];

    public function __construct(
        private readonly CompanyPaymentMethodManagementInterface $paymentMethods
    ) {
    }

    public function execute(Observer $observer): void
    {
        $event = $observer->getEvent();

        $quote = $event->getData('quote');
        if (!$quote instanceof Quote) {
            return;
        }
        $companyId = (int) $quote->getData('company_id');
        if ($companyId === 0) {
            // Personal cart: leave B2C payment methods alone.
            return;
        }
        $unitId = $this->toIntOrNull($quote->getData('company_unit_id'));

        $result = $event->getData('result');
        $method = $event->getData('method_instance');
        if (!$result instanceof DataObject || !$method instanceof MethodInterface) {
            return;
        }
        if (!$result->getData('is_available')) {
            // Something upstream already disabled it; nothing to add.
            return;
        }

        $allowed = $this->allowedFor($companyId, $unitId);
        if ($allowed === []) {
            // No allow-list configured for this context: do not restrict.
            return;
        }

        if (!in_array($method->getCode(), $allowed, true)) {
            $result->setData('is_available', false);
        }
    }

    /**
     * @return string[]
     */
    private function allowedFor(int $companyId, ?int $unitId): array
    {
        $key = $companyId . ':' . ($unitId ?? 'null');

        return $this->allowed[$key]
            ??= $this->paymentMethods->getAllowedMethodCodes($companyId, $unitId);
    }

    private function toIntOrNull(mixed $value): ?int
    {
        return ($value === null || $value === '') ? null : (int) $value;
    }
}
