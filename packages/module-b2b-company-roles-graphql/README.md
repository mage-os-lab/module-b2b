# Mage-OS B2B Company Roles GraphQL

Storefront GraphQL adapter for company-administered role management: it lets a
company's own administrators read and manage roles over a customer token,
without the Magento admin.

- `companyRoles(companyId: Int!)` query — roles for a company the customer
  administers.
- `createCompanyRole` / `updateCompanyRole` / `deleteCompanyRole` mutations.
- A `ResourceValidator` rejects any capability token not declared in the
  `CapabilityRegistry`, mirroring the admin controller's guard so neither path
  can persist an undeclared permission.

## Requirements

Mage-OS / Magento 2 (`magento/framework ^103.0`), PHP 8.3–8.5,
`mage-os/module-b2b-company`, `mage-os/module-b2b-company-roles`.

## Install

```bash
composer require mage-os/module-b2b-company-roles-graphql
bin/magento module:enable MageOS_B2BCompanyRolesGraphQl
bin/magento setup:upgrade
```

## Tests

Unit tests live in `Test/Unit`; run them through the store's PHPUnit.

## License

OSL-3.0 / AFL-3.0. Copyright © Mage-OS.
