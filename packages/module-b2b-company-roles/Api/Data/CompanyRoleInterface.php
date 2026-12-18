<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompanyRoles\Api\Data;

/**
 * A role, matched by its code to the role_code the member carries
 * (company_member.role_code), granting a set of capability tokens (resources).
 * A role with a null company_id is a reusable template (per Gregor's model); PR1
 * only uses company-scoped rows.
 */
interface CompanyRoleInterface
{
    public const ROLE_ID = 'role_id';
    public const COMPANY_ID = 'company_id';
    public const CODE = 'code';
    public const NAME = 'name';
    public const CREATED_AT = 'created_at';

    public function getRoleId(): ?int;

    public function setRoleId(?int $roleId): CompanyRoleInterface;

    /**
     * The owning company, or null for a template role.
     */
    public function getCompanyId(): ?int;

    public function setCompanyId(?int $companyId): CompanyRoleInterface;

    public function getCode(): string;

    public function setCode(string $code): CompanyRoleInterface;

    public function getName(): string;

    public function setName(string $name): CompanyRoleInterface;

    /**
     * The capability tokens (resources) this role grants.
     *
     * @return string[]
     */
    public function getResources(): array;

    /**
     * @param string[] $resources
     */
    public function setResources(array $resources): CompanyRoleInterface;
}
