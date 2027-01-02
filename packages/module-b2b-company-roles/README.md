# Mage-OS B2B Company Roles

Per-company roles for the Mage-OS B2B suite: a role grants a set of **capability
tokens**, and a member's role determines what they may do. The module is
optional — company core's `BaseMemberPermissions` already honours the built-in
`admin`/`buyer` codes; installing this module adds **custom** role codes with
their own capability sets (the base codes keep their fixed permissions).

- `CompanyRoleInterface` + repository. Roles are company-scoped, with reusable
  **template roles** (null company) the key leaves unconstrained.
- A `CapabilityRegistry` of declared tokens; a role may only grant declared
  capabilities (enforced on admin save and over GraphQL).
- The base codes `admin`/`buyer` are **reserved**: a custom role may not use one
  (rejected on admin save and over GraphQL), since their permissions are built in
  and a role row could not change them — it would only advertise a grant the
  resolver ignores. `setup:upgrade` removes any such rows left by earlier builds.
- Admin UI (ACL-gated) to manage roles and their capabilities.
- Overrides `MemberPermissionResolverInterface` so capability checks resolve
  from the member's role.

## Requirements

Mage-OS / Magento 2 (`magento/framework ^103.0`), PHP 8.3–8.5,
`mage-os/module-b2b-company`.

## Install

```bash
composer require mage-os/module-b2b-company-roles
bin/magento module:enable MageOS_B2BCompanyRoles
bin/magento setup:upgrade
```

## Upgrade notes

### Reserved role codes

The base codes `admin` and `buyer` are now reserved. New custom roles with those
codes are rejected (admin + API), and `setup:upgrade` runs a one-time patch that
removes any existing rows carrying them.

The reservation is **case-sensitive** — only the literal codes `admin` and
`buyer` are base codes, matching the resolver. Differently-cased codes such as
`Buyer` or `ADMIN` are ordinary custom roles: they are left untouched and keep
working.

**Migrating a custom `admin`/`buyer` role.** If an earlier install used the
lowercase code `admin` or `buyer` as a *custom* role with its own capabilities,
those capabilities stop applying after the upgrade: the code is now answered by
the built-in base role (`admin` = all, `buyer` = none, since plain buying is not
capability-gated), and the old row is removed. To preserve a custom grant set,
recreate the role under a **new code** (e.g. `purchaser`) with the same
capabilities and repoint its members — set `company_member.role_code` to the new
code — either before upgrading or right after. Members left on `admin`/`buyer`
simply take the built-in base permissions.

### Upgrade the Company core alongside the Roles packages

This release of `module-b2b-company-roles` (and its GraphQL adapter) depends on
Company core **`~1.1.0`** — the minor that adds `BaseRolePermissions` and
`ActiveMemberRole`, which the role resolver needs. The suite versions in
lockstep, so the Roles packages pin the core to its `1.1.x` line rather than an
open `^1.1`: the previously released core shipped `branch-alias: dev-main:
1.x-dev`, which makes an installed `dev-main` core satisfy `^1.1` and let a
partial `composer update 'mage-os/module-b2b-company-*'` bump only the Roles
packages while leaving the old core locked — which then fatals at DI
compilation. The minor-locked `~1.1.0` excludes that dev-main ceiling.

Each B2B package carries an explicit `version`, so Composer resolves the
constraint deterministically (including in CI's detached-merge checkout, where a
branch-alias would not). Run a single `composer update mage-os/module-b2b-*` so
Company and Roles move together. A partial update that would keep an
incompatible core is **refused** with an actionable error ("Make sure you list
it as an argument for the update command") rather than silently leaving a broken
combination. Three cases — a fresh resolve, a 1.0.x core, and a partial upgrade
from a previous-release lock — are covered by
`dev/tests/composer/core-version-guard.sh` in CI.

## Tests

Unit tests live in `Test/Unit`; run them through the store's PHPUnit.

## License

OSL-3.0 / AFL-3.0. Copyright © Mage-OS.
