# Mage-OS B2B Sales

Records which **company**, **unit** and **member** a quote and an order are for,
so a company's purchases are attributed and the order keeps an immutable record
of the context it was placed in.

- Nullable `company_id`, `company_unit_id`, `company_member_id` on `quote` and
  `sales_order`, plus `company_name` / `company_unit_name` / `payment_terms`
  **snapshots** on the order. Nullable and FK-free on purpose: B2C orders coexist
  (a null company is a personal order), and the order's snapshot survives the
  company or unit being renamed, closed or removed.
- Extension attributes + read plugins surface the context on the cart and order
  APIs.
- An observer on `sales_model_service_quote_submit_before` copies the cart's
  context onto the order, with its snapshots, at placement time. `payment_terms`
  is a Purchase Order concept: it is snapshotted only when the order is paid by
  Purchase Order, and the buying unit's own terms win over the company's when set
  (most-specific-wins).

This is **Slice A** of the purchasing spine (attribution). The buying-context
switch (Slice B) and checkout enforcement / pricing (Slice C) build on these
columns.

## Buying context (storefront)

A member may buy as their company or privately, each option keeping its **own
cart** (items never move between them — Gregor's rule 3). `BuyingContextManagement`
owns the rules; the storefront wiring here makes the switch work:

- **Selection lives in the customer session** (`Model\Session\BuyingContextSelection`,
  stored via `SelectionStorageInterface`). It is the source of truth; the cart
  only carries a stamped copy.
- `Model\ApplyBuyingContextSelection` is the entry point a selector / header
  switcher calls: it resolves (and creates if needed) the option's cart through
  `getCartForContext`, records the selection, and points the checkout session at
  that cart.
- A **frontend-only** `around` plugin on `CartRepositoryInterface::getActiveForCustomer`
  (`Plugin\LoadSelectedOptionCart`) makes the storefront load the *selected*
  option's cart rather than the newest one. REST, GraphQL and admin keep native
  behaviour (they address carts by id).
- **`b2b/buying_context/allow_private_purchases`** (website scope, default *Yes*):
  set to *No* for a B2B-only website, and company members can no longer open a
  personal cart there (non-members are unaffected). Enforced in
  `getCartForContext`, so it covers every channel.

The Luma selector lives at **`/b2b/context`** (route `b2b`): a non-cacheable
page listing the options with a form-key-protected POST to
`Controller\Context\Apply`, reached from the My Account navigation.
`Block\Context\Selector` + `Model\BuyingContextOptions` build the list.

An inline **header dropdown** gives the same switch from any page. It is
FPC-safe: the header markup is static and the per-customer options are delivered
by the `b2b-buying-context` customer-data section (`Model\CustomerData\
BuyingContextSection`) and rendered by a knockout component
(`view/frontend/web/js/view/buying-context-switcher.js`). Members see a select;
guests and non-members see nothing. Changing it posts to the same
`Controller\Context\Apply` via `requestSubmit()` (so the native submit event
fires and customer-data reloads the cart + context sections); `sections.xml`
maps the apply action to both sections.

The Hyvä storefront is a follow-up; the GraphQL channel uses
`selectBuyingContext` (module-b2b-sales-graphql) instead of this session.

## Requirements

Mage-OS / Magento 2 (`magento/framework ^103.0`), PHP 8.3–8.5,
`mage-os/module-b2b-company`, `magento/module-quote`, `magento/module-sales`,
`magento/module-checkout`, `magento/module-customer`, `magento/module-store`.

## Install

```bash
composer require mage-os/module-b2b-sales
bin/magento module:enable MageOS_B2BSales
bin/magento setup:upgrade
```

## Upgrade notes

### Upgrade the Company core alongside this package

The payment-terms snapshot reads the buying unit's terms through
`CompanyUnitInterface::getPaymentTerms()`, added to the Company core in the same
release, so `mage-os/module-b2b-company` and `mage-os/module-b2b-sales` must move
together:

- An **older Sales** package does not read the unit's terms, so a Purchase Order
  snapshots the company-wide terms even when the unit overrides them (e.g. NET45
  instead of the unit's NET15).
- `getPaymentTerms()` / `setPaymentTerms()` are an `@api` addition to
  `CompanyUnitInterface`. A **custom implementation** of that interface (rather
  than the shipped `CompanyUnit` model) must add the two methods or it will fail
  to load under the new Sales package.

Run a single `composer update mage-os/module-b2b-*` so both upgrade at once.

## Tests

Unit tests live in `Test/Unit`; run them through the store's PHPUnit.

## License

OSL-3.0 / AFL-3.0. Copyright © Mage-OS.
