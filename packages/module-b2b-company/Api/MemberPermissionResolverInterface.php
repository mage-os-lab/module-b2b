<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Api;

/**
 * Answers whether a member holds a capability within a company.
 *
 * This is the companion to FieldVisibility::getRequiredPermission: that says
 * *which* capability a field requires, this says whether a given member *has*
 * it. The two are deliberately separate — a field's policy lives with the field,
 * while who-can-do-what is a company's own concern, filled in by an optional
 * roles module.
 *
 * Company core ships only a deny-all default (nobody holds any capability), so a
 * field that requires one is locked until a capability provider is installed.
 * That keeps the default fail-closed and lets the roles module be optional.
 */
interface MemberPermissionResolverInterface
{
    /**
     * @param int $customerId The native customer behind the membership.
     * @param int $companyId   The company the capability is scoped to.
     * @param string $permission The capability token, e.g. "manage_purchasing".
     * @return bool True only if the member is known to hold the capability.
     */
    public function isAllowed(int $customerId, int $companyId, string $permission): bool;
}
