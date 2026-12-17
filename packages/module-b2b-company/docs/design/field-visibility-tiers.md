# Design note: field visibility tiers & the blessed path for custom fields

Status: **draft for discussion** (issue #8) · Owner: Nico · Scope: Company core + its REST/GraphQL adapters

## The problem (Lau, issue #8)

Merchants and extensions will add extra fields to B2B entities — companies,
members, addresses, and later sites. Some are **admin-controlled** (e.g. an
internal note on *why* a company was approved for a feature) and some are
**customer-controlled** (e.g. what special equipment a site has). The module
should ship a clear, blessed way to add both.

The trap: in Magento, excluding a field from a frontend form does **not** hide
it from the API. Customer Custom Attributes, and extension attributes in
general, are **readable and writable over customer GraphQL/REST** because the
default API surface is a *passthrough* over the entity. An admin-only field
added the naive way leaks the moment the entity is exposed.

## Principle

1. **Default-deny on the customer API.** A field is admin-only unless it is
   *explicitly* declared customer-visible. The customer-facing adapters are
   **allowlists**, never passthroughs — they never serialise the raw entity or
   its extension attributes.
2. **A field states its tier up front**, in one place, when it is added.
3. **Core owns the contract; adapters enforce it.** Company core defines the
   tiers and a `FieldVisibility` service; the separate REST/GraphQL/Luma/Hyvä
   adapter modules consult it (matches Gregor's separate-adapter-module rule).

## Tiers and audiences

A **field** has one declared **tier**:

| Tier | Customer may read | Customer may write |
|------|:---:|:---:|
| `admin` (default) | ✗ | ✗ |
| `customer_read` | ✓ | ✗ |
| `customer_write` | ✓ | ✓ |

A **request** has an **audience** — the token the adapter is serving:
`admin` (admin ACL already gates it, so it sees/writes everything) or
`customer`. An **undeclared field is `admin`**, so forgetting to declare a
field fails *closed* (hidden), never *open* (leaked).

> Ownership stays a separate, always-on check: a `customer`-audience
> request only ever resolves **its own** company/member/address rows. Tiers
> decide *which fields* of an allowed row are visible; ownership decides
> *which rows*. See **Two axes: which fields vs which rows** below.

## Who may touch it: the optional `permission`

A tier answers *admin vs customer*. A **`permission`** answers *which members* —
**without naming roles on the field**. A customer field may declare one
capability token it requires:

```
company_address.site_equipment → tier: customer_write, permission: manage_site_details
```

- **No `permission`** (the common case): any active member of the owning
  company, per the tier.
- **With a `permission`**: the member must hold that capability.

**Multiple roles fall out for free.** The field never lists roles — it names one
capability, and the `CompanyRoles` module lets *any number of roles* grant that
capability. "These three roles may edit this field" is expressed as "these three
roles grant `manage_site_details`"; the declaration doesn't change when a fourth
role is added, and a member qualifies if **any** of their roles grant it. This
mirrors Magento admin ACL: a controller requires a *resource*; roles grant
resources.

**v1, before `CompanyRoles` exists:** members have a single `role_code`
(`admin` / `buyer`), so a `permission`-gated field falls back to "company
`admin` members only" — coarse but safe. When `CompanyRoles` lands it replaces
that fallback with real capability resolution, and **no declaration changes**.

## Two axes: which fields vs which rows

Field visibility is one axis — *which fields of a record a request may read or
write*. There is a second, independent axis — *which records a request may
reach at all* — and they compose rather than merge:

- **Fields** → `FieldVisibility` (this note), keyed on `(entity, field)`.
- **Records** → an access check the adapter runs first. In v1 that check is
  plain **ownership**: a customer only ever resolves their own company / member
  / address rows (and, later, their own orders). The customer GraphQL adapter
  already enforces this.

Ownership covers the common case, but some rules have to look at both the record
*and* the user — e.g. "a buyer sees only the orders they placed, a company admin
sees every order placed for their company." That can't be written as a static
tier or capability token; it needs code. The intended extension point is a
**policy class** the adapter consults for the record axis, next to
`FieldVisibility` for the field axis:

```php
public function canView(OrderInterface $order, CustomerInterface|UserInterface $user): bool
{
    if ($user instanceof UserInterface) {
        return true; // store (admin panel) user
    }
    if ((int) $order->getCustomerId() === (int) $user->getId()) {
        return true; // the customer who placed it
    }
    // A company admin sees orders placed for a company they administer. The
    // order snapshots the company it was bought for (Gregor's rule) and never
    // changes it, so we simply ask whether this user is an active admin of
    // that company.
    return $this->memberships->isActiveAdmin((int) $user->getId(), (int) $order->getCompanyId());
}
```

The `permission` capability token stays for the simple, declarative case (a role
either holds a capability or not); a policy class is for the relational case.
**v1 ships ownership only**; policy classes land with `CompanyRoles`. Naming the
seam now keeps the record axis from leaking into the field map.

## Fields are names, not columns

A `(entity, field)` entry is a **logical field name on the API surface**, not a
database column. So a *computed* value — e.g. a store-credit balance that is the
sum of a ledger, never a stored column — declares a tier exactly like a stored
field:

```
company.store_credit_balance → customer_read
```

The adapter checks `isReadable('company', 'store_credit_balance', AUDIENCE_CUSTOMER)`
by that name before it computes and returns the value. Nothing in the contract
assumes storage.

## The blessed path (how you add a field)

1. Add the field to the entity the native way — an extension attribute
   (`extension_attributes.xml`) or, for a core field, a column in
   `db_schema.xml`.
2. **Declare its tier** (and optional `permission`). Today that is `di.xml`,
   merged across modules, so a third party declares its own field in its own
   module. The tier-only shorthand is a string; add a `permission` by using the
   long form:

   ```xml
   <type name="MageOS\B2BCompany\Model\FieldVisibility">
       <arguments>
           <argument name="map" xsi:type="array">
               <item name="company" xsi:type="array">
                   <!-- tier-only shorthand -->
                   <item name="approval_notes" xsi:type="string">admin</item>
               </item>
               <item name="company_address" xsi:type="array">
                   <!-- tier + optional capability -->
                   <item name="site_equipment" xsi:type="array">
                       <item name="tier" xsi:type="string">customer_write</item>
                       <item name="permission" xsi:type="string">manage_site_details</item>
                   </item>
               </item>
           </argument>
       </arguments>
   </type>
   ```

3. **Admin surfaces** (admin UI, admin-token REST): full access, gated by ACL.
4. **Customer surfaces** (customer GraphQL/REST): the adapter runs the entity
   through `FieldVisibility` and exposes only `customer_*` fields, then checks
   any `permission` against the member. Nothing you forgot to declare appears.

## The contract (Company core)

```php
interface FieldVisibilityInterface
{
    public const TIER_ADMIN = 'admin';
    public const TIER_CUSTOMER_READ = 'customer_read';
    public const TIER_CUSTOMER_WRITE = 'customer_write';
    public const AUDIENCE_ADMIN = 'admin';
    public const AUDIENCE_CUSTOMER = 'customer';

    public function getTier(string $entity, string $field): string;              // default TIER_ADMIN
    public function getRequiredPermission(string $entity, string $field): ?string; // null = any member
    public function isReadable(string $entity, string $field, string $audience): bool;
    public function isWritable(string $entity, string $field, string $audience): bool;
    public function filterReadable(string $entity, array $data, string $audience): array;
    public function filterWritable(string $entity, array $data, string $audience): array;
}
```

`FieldVisibility` (reference impl) is a **pure class** backed by the declared
map — no framework deps, covered by the standalone unit suite. It answers *tier*
and *required permission*; the **member → capability** resolution lives in the
adapter (and later `CompanyRoles`), so the pure core never depends on session or
role models. An adapter write check is therefore:

```
isWritable(entity, field, AUDIENCE_CUSTOMER)
  && ownsRow(member, row)
  && (getRequiredPermission(entity, field) is null || member grants it)
```

Entities become `ExtensibleDataInterface` so fields can be added natively:

```php
interface CompanyInterface extends \Magento\Framework\Api\ExtensibleDataInterface { /* … */ }
```

## Enforcement in the adapters (Nico's lane)

- **GraphQL.** The customer `Company` / `CompanyMember` types map a named
  allowlist built from `customer_*` tiers; resolvers **never spread**
  `extension_attributes`. Mutations run the write check above before persisting.
- **REST.** Customer-token endpoints pass entities through
  `filterReadable('…', $data, AUDIENCE_CUSTOMER)` before serialising, and
  incoming payloads through `filterWritable(…)` plus the `permission` check,
  rejecting admin / read-only / unauthorised fields.
- **Admin.** Unrestricted at the tier layer; the admin ACL is the gate.

## Worked examples (Lau's)

| Field | Tier | Permission | Customer GraphQL/REST | Admin |
|-------|------|-----------|------------------------|-------|
| `company.approval_notes` | `admin` | — | never present | read/write |
| `company_address.site_equipment` (→ `site` later) | `customer_write` | `manage_site_details` | member with the capability reads & writes | read/write |

Both are declared in this module's `di.xml` and asserted in the unit test.

## How this relates to Paul's idea (#52–#54): a security layer, not a rival

Paul proposes *richer attribute types* and *auto-generated UI + APIs* from
declarations — the **ergonomics of adding a field**. Those threads deliberately
don't cover access control (#53 even states "GraphQL/REST APIs get the values as
well", i.e. exposed by default). That default-expose is precisely the leak Lau
flagged.

This note is the **security layer that completes Paul's idea**: his generator
decides a field *exists* and gets UI/API; this contract decides *who* may see
and write it. They compose cleanly, and the value each adds is clearer together:

- If Paul's declarative attribute definition lands, **`tier` and `permission`
  become two attributes on that same declaration** — one place to add a field,
  one place to state who may touch it. The generator reads them; its generated
  resolvers call `FieldVisibility`; **default-deny is unchanged**.
- Until then, `di.xml` carries the tier map and the generator isn't required —
  so this layer is useful *now* and still correct *after* Paul's lands.
- Net: Paul's work removes the boilerplate of *adding* a field; this removes the
  footgun of *exposing* one. Neither is complete without the other.

## Decided (was open)

- **Keep `customer_read`** distinct from `customer_write`: read-only customer
  fields are real (an admin-set credit limit or display name a buyer sees but
  can't change).
- **Stay on `di.xml`** for v1 (no new reader/schema; it already merges). Revisit
  only if Paul's richer-attributes declaration lands, and then fold `tier` /
  `permission` into *that*.
- **No per-store-view scoping** of custom fields in v1: a single value per
  entity. Companies are already website-scoped via `company.website_id`.
- **Row-level access is a separate axis, kept out of the field map** (Lau's
  policy question). Ownership covers v1; relational rules ("own orders vs all")
  arrive as policy classes with `CompanyRoles`. See **Two axes** above.
- **Computed / derived values are supported** (Lau's store-credit question): a
  field is a logical name, not a column, so a ledger-derived balance declares a
  tier like any stored field. See **Fields are names, not columns** above.

## Still open for the team

1. **Capability vocabulary.** Who owns the capability tokens (`manage_site_details`,
   …) — does Company core ship a small base set, or does each module mint its
   own, with `CompanyRoles` providing the role→capability mapping?
2. **v1 fallback for `permission`-gated fields.** Is "company `admin` members
   only" the right coarse default before `CompanyRoles` exists, or should an
   undeclared-capability field just be "any active member" until roles land?
