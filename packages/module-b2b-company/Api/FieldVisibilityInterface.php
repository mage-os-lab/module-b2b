<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Api;

/**
 * The blessed path for custom fields on B2B entities: every field added to a
 * company, member or address (and later a site) declares a visibility *tier*,
 * and the customer-facing REST/GraphQL adapters enforce it. Default-deny: a
 * field with no declaration is admin-only and never reaches a customer token.
 *
 * See docs/design/field-visibility-tiers.md (issue #8).
 *
 * @api
 */
interface FieldVisibilityInterface
{
    /**
     * Field tiers — declared per field, the single source of truth for who may
     * touch it.
     */
    public const TIER_ADMIN = 'admin';                   // admin surfaces only
    public const TIER_CUSTOMER_READ = 'customer_read';   // customer may read, not write
    public const TIER_CUSTOMER_WRITE = 'customer_write'; // customer may read and write

    /**
     * Request audiences — the token an adapter is serving. Admin ACL already
     * gates the admin surface, so an admin audience sees and writes everything.
     */
    public const AUDIENCE_ADMIN = 'admin';
    public const AUDIENCE_CUSTOMER = 'customer';

    /**
     * The declared tier of a field, or TIER_ADMIN when nothing declared it.
     */
    public function getTier(string $entity, string $field): string;

    /**
     * The capability a member must hold to act on this field, or null when any
     * active member of the owning company may (subject to the tier). Resolving
     * a member's capabilities is the adapter's job (and later CompanyRoles), so
     * this only reports what the field requires.
     */
    public function getRequiredPermission(string $entity, string $field): ?string;

    public function isReadable(string $entity, string $field, string $audience): bool;

    public function isWritable(string $entity, string $field, string $audience): bool;

    /**
     * Keep only the fields the audience may read. This is what a customer-facing
     * adapter runs an entity through before serialising it, instead of exposing
     * the raw entity / its extension attributes.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function filterReadable(string $entity, array $data, string $audience): array;

    /**
     * Keep only the fields the audience may write, so an incoming customer
     * payload can never set an admin-only or read-only field.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function filterWritable(string $entity, array $data, string $audience): array;
}
