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
 * Company core ships a base-role default: the built-in codes `admin` (all
 * capabilities) and `buyer` (none — buying is not capability-gated) always carry
 * their fixed permissions, and any other code is denied until the roles module
 * installs a resolver that gives custom codes meaning. That keeps the default
 * fail-closed for custom capabilities while the base roles always work.
 */
interface MemberPermissionResolverInterface
{
    /**
     * @param int $customerId The native customer behind the membership.
     * @param int $companyId The company the capability is scoped to.
     * @param int|null $unitId The unit the capability is scoped to, or null for the
     *        whole company. Most-specific-wins: a member's per-unit role (once
     *        CompanyStructure records one) overrides their company role; today a
     *        member has one company-wide role, so this does not yet change the
     *        answer.
     * @param string $permission The capability token, e.g. "manage_purchasing".
     * @return bool True only if the member is known to hold the capability.
     */
    public function isAllowed(int $customerId, int $companyId, ?int $unitId, string $permission): bool;
}
