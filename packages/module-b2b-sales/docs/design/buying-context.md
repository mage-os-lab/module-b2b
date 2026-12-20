# Design note: the buying context (who a customer is buying *as*)

Status: **draft for discussion** (issues #8, follows Gregor's rule 1 & 3) · Owner: Nico · Scope: B2B Sales + its customer adapters · Builds on CompanyUnit (#21) and quote/order attribution (#22, "Slice A")

## The problem

A customer can be an active member of **more than one company** (Gregor's rule 1 —
membership is a many-to-many between customer and company, see `company_member`).
So, unlike Adobe Commerce B2B — which pins a customer to a single company and
therefore never has to ask — our storefront must let a logged-in customer say
**who they are buying as right now**:

- as **themselves** (an ordinary B2C personal order), or
- as a **member of company X**, for one of X's **units**.

Everything downstream hangs off that answer: which customer group (and therefore
which prices) applies, which addresses and payment methods are allowed (later,
Slice C), whose name and terms get snapshotted onto the order (#22), and which
capabilities the member has (later, CompanyRoles).

This note covers **Slice B: setting and reading that context**. It does *not*
cover enforcement — see **Boundary with Slice C** below.

## What a buying context is

A context is the triple already carried on the quote and order by Slice A:

```
(company_id, company_unit_id, company_member_id)
```

…or **personal**, which is all three `null` (a plain B2C order — the nullable
columns are exactly what lets the B2B suite coexist with B2C, #22).

The customer only ever chooses **company + unit**. The rest is derived:

- **`company_member_id` is looked up, never chosen** — it is the one
  `company_member` row for `(this customer, this company)` with `status = ACTIVE`.
  The customer does not pick a membership; being an active member *is* the
  membership.
- **`company_unit_id` defaults to the company's default unit**
  (`CompanyUnitManagement::getDefaultUnit`), so a single-site company never has
  to think about units — the MSI-default-source shape again (#21). A multi-unit
  company may pick another unit it owns.

Validity is always re-checked at switch time (membership can be revoked), so a
stale context can never place an order for a company the customer has left.

## The cart model — decided: one cart, repointed on switch

> **Decision:** the customer has **one active cart**, and switching context
> **repoints that cart**. The active quote's `company_id / company_unit_id /
> company_member_id` columns *are* the current context — there is no separate
> "current context" record to keep in sync.

Reading the current context = reading the active quote's columns. Setting it =
writing them (plus the group, below). This keeps us on Magento's native
"one active quote per customer per store" with **no override of cart
resolution** (`CheckoutSession::getQuote`, `CartRepository::getActiveForCustomer`)
— the hottest, most fragile path in checkout stays untouched.

**The cost, stated plainly:** switching with items already in the cart reprices
them (the group changes) and, once Slice C restricts products per context, could
make some items invalid. So **a non-empty switch is a deliberate, confirmed
action** — the storefront confirms, and the service reprices (Slice C will also
prune now-disallowed items). A customer cannot silently carry personal-priced
items into a company order or vice-versa.

### Why not parallel carts (one per context)

A richer model keeps a separate quote per context and a pointer to the active
one, so a personal cart and a work cart can coexist and a switch loses nothing.
It is the better *end state*, but it requires **multiple active quotes per
customer** and **plugins overriding core cart resolution** — real risk on the
checkout path, for a model (#8) that is not even settled yet. We are explicitly
**not** building it in Slice B.

**It stays open as a clean later step:** the data model does not change to get
there — the quote already carries the context columns (#22), so parallel carts
become "allow more than one active quote and select by the current-context
pointer" without a migration or a schema change. Deferring it costs us nothing
structurally.

## The switch operation

A single core service in `module-b2b-sales` owns the write path:

```php
interface BuyingContextManagementInterface
{
    /** All null => switch to personal (B2C). */
    public function setContext(int $customerId, ?int $companyId, ?int $unitId): BuyingContextInterface;

    /** The active cart's current context (personal => a context with null ids). */
    public function getContext(int $customerId): BuyingContextInterface;
}
```

`setContext(companyId != null)` does, in order:

1. **Validate membership** — the customer has an `ACTIVE` `company_member` row for
   `companyId`; resolve `company_member_id` from it. No membership → reject
   (fail closed).
2. **Resolve the unit** — `unitId` must belong to `companyId`; if omitted, use the
   company's default unit.
3. **Stamp the active cart** — set `company_id / company_unit_id /
   company_member_id` on the active quote.
4. **Switch the customer group** — set the quote's `customer_group_id` to the
   company's `customer_group_id` when the company declares one (see **Pricing**).
5. **Recalculate** — collect totals so prices reflect the new group.

`setContext(null)` is the mirror image: clear the three columns and restore the
quote's group to the customer's own group, then recalculate.

Steps 3–5 run **only after** 1–2 pass, so an invalid request never mutates the
cart.

## Pricing rides the group switch (and nothing more here)

B2B pricing in the MVP is **mostly free**. A company points at a
`customer_group_id` (already on the company, admin-set, #— see company form). In
company context the quote adopts that group, so **native group and tier pricing
apply** with no pricing engine of our own. Leaving company context restores the
customer's own group.

That is the *whole* of pricing in Slice B. Contract / per-company-unit price
lists are a **separate later module** — do not build a pricing engine here.

> **Implementation note / risk.** Magento normally keeps a logged-in customer's
> quote group in sync with their *customer* group. Overriding it per-context on
> the quote needs care so core does not reset it on the next load; this is a
> known seam to nail down in implementation (likely a small guard around quote
> load / group assignment), and is called out as a risk rather than hand-waved.

## Where it lives

- **Core service** → `module-b2b-sales` (it already depends on Company core and
  on Quote/Sales, #22). `BuyingContextManagementInterface` +
  `BuyingContextInterface` (a small read DTO: the ids plus the resolved company
  and unit for display).
- **Customer GraphQL adapter** → a **separate** `module-b2b-sales-graphql`
  (Gregor's separate-adapter-module rule; matches `module-b2b-company-graphql`).
  This is Nico's lane.
- No admin surface: context is a storefront concept. Admins see the *result* on
  the order (the snapshots, #22).

## GraphQL surface (sketch — Nico's lane)

The read side of "what can I switch to" is already there: `customer { companies
{ id name units { id name is_default } } }` (#23). Slice B adds the current
context and the switch:

```graphql
type Query {
    currentBuyingContext: BuyingContext!
        @doc(description: "The context the authenticated customer's active cart is in. Personal => company null.")
}

type Mutation {
    setBuyingContext(input: SetBuyingContextInput!): BuyingContext!
        @doc(description: "Switch the active cart's buying context. Validates membership; omit company_id for personal.")
}

input SetBuyingContextInput {
    company_id: Int   # null / omitted => personal (B2C)
    unit_id: Int      # optional; defaults to the company's default unit
}

type BuyingContext {
    company: Company       # null when personal
    unit: CompanyUnit      # null when personal
    cart: Cart             # the repointed active cart, so the client re-reads totals
}
```

The mutation runs behind the same **ownership gate** the other customer
resolvers use (authenticated customer only; a guest is rejected), and membership
validation is the service's job, so the resolver stays thin.

## Boundary with Slice C (enforcement)

Slice B **sets** context; it does not **police** it. The following are
explicitly Slice C (or later), not this note:

- Allowed **addresses** and **payment methods** drawn from the unit.
- **Purchase Order** payment method, **net terms** / company-credit behaviour
  (payment_terms is only a snapshot today, #22 — no enforcement).
- **Capability checks** — e.g. "this member's role may place an order for the
  company" — via CompanyRoles + the policy seam from the field-visibility note.
- **Pre-placement validation** and **pruning** of items a context disallows.
- Approval workflows, requisition lists, shared / negotiable quotes, contract
  pricing — all separate later modules.

## Coexistence with B2C

Nothing here changes the B2C path. A customer who never switches context has an
active cart with all three columns `null`, which is an ordinary personal order —
the same code path a store with no B2B members already runs. Guests have no
membership and therefore only the personal context.

## Edge cases

- **Membership revoked while a context is active** — the next `getContext` /
  `setContext` re-validates and falls back to personal; a revoked member can
  never place a company order.
- **Company has no `customer_group_id`** — keep the customer's own group; pricing
  is simply unchanged in that context. Valid and intentional.
- **Logout** — the active cart (and thus its stamped context) persists as any
  Magento cart does; on next login the customer resumes where they were. There
  is no separate context state to restore.
- **A customer who is a member of exactly one company** — still must switch into
  it explicitly (we do not auto-enter a company context). Auto-selecting a sole
  membership is a possible convenience, left open below.

## Decided (was open)

- **One cart, repointed on switch** (not parallel carts) for the MVP — minimal,
  no cart-resolution override, and forward-compatible with parallel carts later
  with no schema change. See **The cart model**.
- **The active quote's columns are the context** — no separate current-context
  record to keep in sync.
- **`company_member_id` is derived, not chosen** — from the active membership.
- **Pricing is the group switch only** — native group/tier pricing; no pricing
  engine; contract price-lists are a later module.
- **Context is customer-scoped, storefront-only** — no admin context; admins see
  the order snapshots.

## Still open for the team

1. **Non-empty switch: confirm, or block?** We chose *confirm + reprice*. A
   stricter line is to **refuse** a switch while the cart has items (empty or
   check out first) — simpler, no silent reprice, more restrictive UX. Worth a
   team call.
2. **Auto-enter a sole membership?** If a customer is an active member of exactly
   one company, do we default them into that company context, or always start
   personal and make them switch? (Convenience vs explicitness.)
3. **Where does the current-context pointer go when parallel carts land?**
   Session (per-device, ephemeral) vs a small persistent per-customer record
   (survives devices). Not needed for the one-cart MVP; decide when Slice-B-next
   is scheduled.
4. **Group override seam.** Confirm the exact mechanism that keeps the
   per-context quote group from being reset to the customer group on load (the
   risk noted under **Pricing**).
