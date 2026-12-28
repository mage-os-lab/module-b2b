# Mage-OS B2B Company GraphQL

Customer-facing storefront GraphQL adapter (a read model) over the B2B Company
core. It exposes only what an authenticated customer may see of the companies
they belong to — never the admin surface.

- `companies` query — the companies the authenticated customer is an active
  member of (guests are rejected; empty for a customer with no memberships).
- A `Company` type with `members`, `addresses` and `custom_attributes` child
  resolvers, each gated by the same ownership check as the entry query.
- Every field passes through `FieldVisibilityInterface` (**default-deny**): only
  fields declared `customer_read` / `customer_write` in the core visibility map
  are exposed, so admin-only data can never leak through a customer token.
- `setCompanyCustomAttribute` mutation — writes only customer-writable fields.

## Requirements

Mage-OS / Magento 2 (`magento/framework ^103.0`), PHP 8.3–8.5,
`mage-os/module-b2b-company`.

## Install

```bash
composer require mage-os/module-b2b-company-graphql
bin/magento module:enable MageOS_B2BCompanyGraphQl
bin/magento setup:upgrade
```

## Tests

Unit tests live in `Test/Unit`; run them through the store's PHPUnit.

## License

OSL-3.0 / AFL-3.0. Copyright © Mage-OS.
