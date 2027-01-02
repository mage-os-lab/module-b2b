# Mage-OS B2B Company

B2B Company core for Mage-OS: **companies**, their **members**, and **company
addresses**, with an admin UI and an HMAC-signed member invite/accept flow.

- `CompanyInterface`, `CompanyMemberInterface`, `CompanyAddressInterface` —
  extensible entities (`ExtensibleDataInterface`) with repositories.
- Admin grids and forms for companies and members (ACL-gated).
- Member invite: an admin invites an email, the invitee gets a signed link and
  binds their customer account on accept. Inviting is idempotent per address —
  re-inviting reuses the same membership row and re-issues it (rotating the link
  and restarting the clock) rather than stacking duplicates, and an already-active
  member cannot be re-invited. Links expire after a configurable lifetime
  (`CompanyMemberManagement`'s `inviteLifetimeDays`, default 7; 0 disables expiry).
- Payment-method allow-list: the company form's **Allowed Payment Methods** field
  limits checkout (when buying as the company) to the chosen methods; empty means
  no restriction. `CompanyPaymentMethodManagementInterface` resolves it
  most-specific-wins (a unit's own list overrides the company's); enforcement
  lives in `mage-os/module-b2b-sales`. The form also has a **Per-Unit Payment
  Methods** section — one multiselect per unit — so a unit can override the
  company-wide list; leaving a unit's field empty inherits it.

## Requirements

Mage-OS / Magento 2 (`magento/framework ^103.0`), PHP 8.3–8.5.

## Install

```bash
composer require mage-os/module-b2b-company
bin/magento module:enable MageOS_B2BCompany
bin/magento setup:upgrade
```

## Adding a custom field — the blessed path

Adding a domain-specific field to a B2B entity (a company, a member, an address,
and later a site) is a first-class, supported operation. **Follow this path** —
for both the extensibility and the access control it implies. Humans and coding
agents extending this module should treat it as the one sanctioned way in, and
never widen an entity or a resolver to expose a raw field instead.

The worked example below adds `site_equipment` to a company address — a
customer-controlled field a buyer may read and write.

### 1. Declare the field (ships today)

The entities are `ExtensibleDataInterface`, so you add a field from **your own**
module with an extension attribute — nothing in core changes:

```xml
<!-- Vendor/Module/etc/extension_attributes.xml -->
<config xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
        xsi:noNamespaceSchemaLocation="urn:magento:framework:Api/etc/extension_attributes.xsd">
    <extension_attributes for="MageOS\B2BCompany\Api\Data\CompanyAddressInterface">
        <attribute code="site_equipment" type="string"/>
    </extension_attributes>
</config>
```

Persist and load it the usual way (e.g. a plugin on the repository's `save()` /
`get()`), and it round-trips through the entity and the admin-token API.

### 2. Declare who may see and write it (proposed — [#10])

An extension attribute is, by default, **readable and writable over the customer
GraphQL/REST API** — it is a passthrough over the entity. That is the footgun
raised in [#8]: a field you only hid from a form still leaks over the customer
API. The blessed path closes it by making you state a **visibility tier** for
the field, which the customer-facing adapters enforce as an allowlist:

```xml
<!-- Vendor/Module/etc/di.xml -->
<type name="MageOS\B2BCompany\Model\FieldVisibility">
    <arguments>
        <argument name="map" xsi:type="array">
            <item name="company_address" xsi:type="array">
                <item name="site_equipment" xsi:type="array">
                    <item name="tier" xsi:type="string">customer_write</item>
                    <item name="permission" xsi:type="string">manage_site_details</item>
                </item>
            </item>
        </argument>
    </arguments>
</type>
```

**Default-deny:** a field you do not declare is admin-only and never reaches a
customer token — so forgetting to declare one fails *closed* (hidden), never
*open* (leaked). Tiers are `admin` (default), `customer_read`, `customer_write`;
an optional `permission` names a capability the member must hold.

> **Status.** Step 1 (extensibility) ships in this module. Step 2
> (`FieldVisibility`) is a design proposal under review in [#10]; the rationale
> and the full contract are in `docs/design/field-visibility-tiers.md` on that
> branch. Until it lands, add fields via step 1 and treat customer-API exposure
> deliberately — do not expose company data to a customer token without a
> reviewed allowlist.

[#8]: https://github.com/mage-os-lab/module-b2b/issues/8
[#10]: https://github.com/mage-os-lab/module-b2b/pull/10

## Upgrade notes

### Unreleased

- **Member invitations now rotate their link on every (re)issue.** A new
  `invite_nonce` column on `company_member` is folded into the signed invite
  token, so re-sending an invite always produces a new link — even a resend
  within the same second, which the (second-resolution) `invited_at` alone did
  not change. `setup:upgrade` adds the column (additive, nullable).

  **Action required:** invitations issued *before* this upgrade have no nonce, so
  their tokens no longer verify and the links stop working. Re-send any
  outstanding invitations after upgrading.

- **`CompanyMemberInterface` gained `getInviteNonce(): ?string` /
  `setInviteNonce(?string)`.** If you implement this `@api` interface directly
  (rather than extending the shipped `CompanyMember` model), add the two methods.

- `invite()` now refuses an address that is already an active member whether it
  is matched by the invited email *or* by the customer account that owns it
  (resolved across the company's website, or every website for an All-Websites
  company), and serializes concurrent invites for the same address under a lock,
  so re-invites no longer risk a duplicate-membership save failure. It also
  refuses to run inside an open database transaction.

- Two `@api` interfaces gained a method (for per-unit payment-method admin
  editing). If you **implement** either interface yourself rather than extend the
  shipped class, add the new method:
  - `CompanyPaymentMethodManagementInterface::getConfiguredMethodCodes(int $companyId, ?int $unitId = null): array`
    — the method codes configured for exactly one scope (no company→unit
    inheritance), so an admin field shows a unit's own list rather than the
    resolved fallback.
  - `CompanyUnitManagementInterface::getUnits(int $companyId): array` — a company's
    active units, the default first.

## Tests

Unit tests live in `Test/Unit`. Run them through the store's PHPUnit:

```bash
vendor/bin/phpunit app/code/.../MageOS/B2BCompany/Test/Unit
```

`Test/Integration` holds database-backed tests for the member-invite lifecycle —
the `company_member` `(company_id, customer_id)` unique key, one row reused across
the invite → accept → disable → re-invite cycle, and the refusal to issue an
invite inside an open transaction. They run under Magento's integration framework
against a real database and search engine:

```bash
cd dev/tests/integration
cp phpunit.xml.dist phpunit.xml              # first run only
# set etc/install-config-mysql.php for your DB + search host
php -d memory_limit=-1 ../../../vendor/bin/phpunit \
    ../../../vendor/mage-os/module-b2b-company/Test/Integration
```

Because `invite()` refuses to run inside a transaction, these tests use
`@magentoDbIsolation disabled` and clean up their own rows; CI runs them as the
`integration-tests` job with MariaDB and OpenSearch service containers.

## License

OSL-3.0 / AFL-3.0. Copyright © Mage-OS.
