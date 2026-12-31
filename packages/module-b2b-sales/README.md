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
  context onto the order, with its snapshots, at placement time.

This is **Slice A** of the purchasing spine (attribution). The buying-context
switch (Slice B) and checkout enforcement / pricing (Slice C) build on these
columns.

## Requirements

Mage-OS / Magento 2 (`magento/framework ^103.0`), PHP 8.3–8.5,
`mage-os/module-b2b-company`, `magento/module-quote`, `magento/module-sales`.

## Install

```bash
composer require mage-os/module-b2b-sales
bin/magento module:enable MageOS_B2BSales
bin/magento setup:upgrade
```

## Tests

Unit tests live in `Test/Unit`; run them through the store's PHPUnit.

## License

OSL-3.0 / AFL-3.0. Copyright © Mage-OS.
