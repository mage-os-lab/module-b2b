<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Model;

use MageOS\B2BCompany\Api\FieldVisibilityInterface;

/**
 * Default-deny field visibility.
 *
 * The tier map is declared in di.xml, which Magento merges across every module
 * that adds a field — so a third party that adds `company.credit_limit` states
 * its tier in its own di.xml, in one place, and the customer adapters pick it up
 * with no further wiring. A field nobody declared is TIER_ADMIN, so forgetting
 * to declare it fails closed (hidden), never open (leaked).
 *
 * Pure class on purpose: no framework dependencies, so the rule is covered by
 * the standalone unit suite.
 */
class FieldVisibility implements FieldVisibilityInterface
{
    /**
     * A field entry is either the tier as a string (shorthand), or an array
     * ['tier' => ..., 'permission' => ...] when it also needs a capability.
     *
     * @param array<string, array<string, string|array<string, string>>> $map
     *        entity => [field => tier | ['tier' => ..., 'permission' => ...]]
     */
    public function __construct(
        private readonly array $map = []
    ) {
    }

    public function getTier(string $entity, string $field): string
    {
        $entry = $this->map[$entity][$field] ?? null;

        if (is_array($entry)) {
            return $entry['tier'] ?? self::TIER_ADMIN;
        }

        return $entry ?? self::TIER_ADMIN;
    }

    public function getRequiredPermission(string $entity, string $field): ?string
    {
        $entry = $this->map[$entity][$field] ?? null;

        if (is_array($entry) && !empty($entry['permission'])) {
            return (string) $entry['permission'];
        }

        return null;
    }

    public function isReadable(string $entity, string $field, string $audience): bool
    {
        if ($audience === self::AUDIENCE_ADMIN) {
            return true;
        }

        return in_array(
            $this->getTier($entity, $field),
            [self::TIER_CUSTOMER_READ, self::TIER_CUSTOMER_WRITE],
            true
        );
    }

    public function isWritable(string $entity, string $field, string $audience): bool
    {
        if ($audience === self::AUDIENCE_ADMIN) {
            return true;
        }

        return $this->getTier($entity, $field) === self::TIER_CUSTOMER_WRITE;
    }

    public function filterReadable(string $entity, array $data, string $audience): array
    {
        return array_filter(
            $data,
            fn (string $field): bool => $this->isReadable($entity, $field, $audience),
            ARRAY_FILTER_USE_KEY
        );
    }

    public function filterWritable(string $entity, array $data, string $audience): array
    {
        return array_filter(
            $data,
            fn (string $field): bool => $this->isWritable($entity, $field, $audience),
            ARRAY_FILTER_USE_KEY
        );
    }
}
